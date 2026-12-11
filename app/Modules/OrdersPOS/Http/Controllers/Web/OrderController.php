<?php

namespace App\Modules\OrdersPOS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\Catalog\Models\Service;
use App\Modules\Customers\Models\Customer;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Http\Requests\RecordPaymentRequest;
use App\Modules\OrdersPOS\Http\Requests\StoreOrderRequest;
use App\Modules\OrdersPOS\Http\Requests\UpdateOrderRequest;
use App\Modules\OrdersPOS\Http\Requests\UpdateOrderStatusRequest;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;
use App\Modules\WhatsAppNotifications\Services\WhatsAppMessageBuilder;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        $search = $request->string('q')->toString();
        $statusFilter = $request->string('status')->toString();
        $branchId = $request->integer('branch_id');
        $perPage = PaginatorHelper::resolvePerPage($request);

        $orders = Order::query()
            ->with(['customer', 'items', 'branch'])
            ->search($search)
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($branchId > 0, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'branchId' => $branchId,
            'perPage' => $perPage,
            'branches' => Branch::query()->where('status', 'active')->orderByDesc('is_default')->orderBy('name')->get(),
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function createPos(Request $request, TenantContext $tenantContext): View
    {
        abort_unless($request->user()?->can('orders.create'), 403);

        $selectedCustomerId = $request->old('customer_id') ?: ($request->filled('customer_id') ? $request->integer('customer_id') : null);
        $selectedCustomer = $selectedCustomerId
            ? Customer::query()->with('measurements.template')->withCount('orders')->find((int) $selectedCustomerId)
            : null;

        return view('orders.pos', [
            ...$this->loadOrderFormContext($tenantContext, $selectedCustomer),
            'selectedCustomer' => $selectedCustomer,
        ]);
    }

    public function storePos(StoreOrderRequest $request, OrderBookingService $bookingService): RedirectResponse
    {
        $order = $bookingService->book(
            $request->validated(),
            $request->user()?->id,
            $this->extractPhotosByIndex($request)
        );

        return redirect()->route('orders.show', $order)
            ->with('status', "Order {$order->order_number} booked successfully.");
    }

    public function edit(Request $request, Order $order, TenantContext $tenantContext): View
    {
        abort_unless(
            $request->user()?->can('orders.create') || $request->user()?->can('orders.update_status'),
            403
        );

        $order->load(['customer.measurements.template', 'branch', 'items.photos']);
        $order->customer?->loadCount('orders');

        return view('orders.edit', [
            ...$this->loadOrderFormContext($tenantContext, $order->customer),
            'order' => $order,
        ]);
    }

    public function update(
        UpdateOrderRequest $request,
        Order $order,
        OrderBookingService $bookingService
    ): RedirectResponse {
        $updatedOrder = $bookingService->update(
            $order,
            $request->validated(),
            $request->user()?->id,
            $this->extractPhotosByIndex($request)
        );

        return redirect()->route('orders.show', $updatedOrder)
            ->with('status', "Order {$updatedOrder->order_number} updated successfully.");
    }

    public function show(
        Request $request,
        Order $order,
        TenantContext $tenantContext,
        WhatsAppMessageBuilder $whatsAppBuilder
    ): View {
        abort_unless($request->user()?->can('orders.view'), 403);

        $order->load(['customer', 'branch', 'items.photos', 'payments', 'statusLogs.changedBy']);
        $company = Company::query()->findOrFail($tenantContext->companyId());

        $event = NotificationEvent::fromOrderStatus($order->statusEnum())
            ?? NotificationEvent::PAYMENT_REMINDER;

        return view('orders.show', [
            'order' => $order,
            'company' => $company,
            'statuses' => OrderStatus::cases(),
            'whatsappEnUrl' => $whatsAppBuilder->buildClickToSendUrl($order, $company, $event, 'en'),
            'whatsappHiUrl' => $whatsAppBuilder->buildClickToSendUrl($order, $company, $event, 'hi'),
        ]);
    }

    public function recordPayment(
        RecordPaymentRequest $request,
        Order $order,
        OrderStatusAndPaymentService $service
    ): RedirectResponse {
        $service->recordPayment($order, $request->validated(), $request->user()?->id);

        return redirect()->route('orders.show', $order)
            ->with('status', 'Payment recorded.');
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderStatusAndPaymentService $service
    ): RedirectResponse {
        $service->updateStatus(
            $order,
            OrderStatus::from($request->string('status')->toString()),
            $request->input('rack_location'),
            $request->input('notes'),
            $request->user()?->id
        );

        return redirect()->route('orders.show', $order)
            ->with('status', 'Order status updated.');
    }

    public function destroy(Request $request, Order $order, OrderBookingService $bookingService): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.delete'), 403);

        $orderNumber = $order->order_number;
        $bookingService->delete($order);

        return redirect()->route('orders.index')
            ->with('status', "Order {$orderNumber} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function loadOrderFormContext(TenantContext $tenantContext, ?Customer $selectedCustomer = null): array
    {
        $customers = Customer::query()
            ->with('measurements.template')
            ->withCount('orders')
            ->orderBy('name')
            ->limit(250)
            ->get();

        if ($selectedCustomer && ! $customers->contains('id', $selectedCustomer->id)) {
            $customers->prepend($selectedCustomer);
        }

        $branches = Branch::query()
            ->where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $activeBranchId = $tenantContext->branchId()
            ?? $branches->firstWhere('is_default', true)?->id
            ?? $branches->first()?->id;

        return [
            'company' => Company::query()->findOrFail($tenantContext->companyId()),
            'branches' => $branches,
            'activeBranchId' => $activeBranchId,
            'customers' => $customers,
            'services' => Service::query()->with('category')->where('status', 'active')->orderBy('name')->get(),
        ];
    }

    /**
     * @return array<int, array<int, \Illuminate\Http\UploadedFile>>
     */
    private function extractPhotosByIndex(Request $request): array
    {
        $photosByIndex = [];
        $sequentialIndex = 0;

        foreach (array_keys($request->input('items', [])) as $index) {
            $files = $request->file("items.{$index}.photos", []);
            if ($files !== []) {
                $photosByIndex[$sequentialIndex] = $files;
            }
            $sequentialIndex++;
        }

        return $photosByIndex;
    }
}
