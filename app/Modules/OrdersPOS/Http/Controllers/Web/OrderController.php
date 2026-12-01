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
use App\Modules\OrdersPOS\Http\Requests\UpdateOrderStatusRequest;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;
use App\Modules\WhatsAppNotifications\Services\WhatsAppMessageBuilder;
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

        $orders = Order::query()
            ->with(['customer', 'items'])
            ->search($search)
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function createPos(Request $request, TenantContext $tenantContext): View
    {
        abort_unless($request->user()?->can('orders.create'), 403);

        $selectedCustomer = $request->filled('customer_id')
            ? Customer::query()->with('measurements.template')->find($request->integer('customer_id'))
            : null;

        $customers = Customer::query()
            ->with('measurements.template')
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

        return view('orders.pos', [
            'company' => Company::query()->findOrFail($tenantContext->companyId()),
            'branches' => $branches,
            'activeBranchId' => $activeBranchId,
            'customers' => $customers,
            'selectedCustomer' => $selectedCustomer,
            'services' => Service::query()->with('category')->where('status', 'active')->orderBy('name')->get(),
        ]);
    }

    public function storePos(StoreOrderRequest $request, OrderBookingService $bookingService): RedirectResponse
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

        $order = $bookingService->book(
            $request->validated(),
            $request->user()?->id,
            $photosByIndex
        );

        return redirect()->route('orders.show', $order)
            ->with('status', "Order {$order->order_number} booked successfully.");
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
}
