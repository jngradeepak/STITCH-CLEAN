<?php

namespace App\Modules\OrdersPOS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pickup & delivery desk workflow for delivery staff and counter operators.
 */
class DeliveryController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        abort_unless($request->user()?->can('delivery.manage'), 403);

        $search = $request->string('q')->toString();
        $company = Company::query()->findOrFail($tenantContext->companyId());

        $readyOrders = Order::query()
            ->with(['customer', 'branch', 'items'])
            ->where('status', OrderStatus::READY_FOR_DELIVERY->value)
            ->search($search)
            ->orderBy('delivery_date')
            ->orderBy('id')
            ->limit(50)
            ->get();

        $deliveredToday = Order::query()
            ->with(['customer', 'branch'])
            ->where('status', OrderStatus::DELIVERED->value)
            ->whereDate('updated_at', today())
            ->latest('updated_at')
            ->limit(20)
            ->get();

        return view('deliveries.index', [
            'company' => $company,
            'search' => $search,
            'readyOrders' => $readyOrders,
            'deliveredToday' => $deliveredToday,
        ]);
    }

    public function completeDelivery(
        Request $request,
        Order $order,
        OrderStatusAndPaymentService $service
    ): RedirectResponse {
        abort_unless($request->user()?->can('delivery.manage'), 403);

        $validated = $request->validate([
            'collect_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'payment_mode' => ['nullable', 'in:cash,upi,card,bank'],
            'transaction_ref' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $collectAmount = round((float) ($validated['collect_amount'] ?? 0), 2);
        if ($collectAmount > 0) {
            abort_unless($request->user()?->can('payments.collect'), 403);

            $service->recordPayment($order, [
                'amount' => $collectAmount,
                'payment_mode' => $validated['payment_mode'] ?? 'cash',
                'transaction_ref' => $validated['transaction_ref'] ?? null,
            ], $request->user()?->id);
        }

        $freshOrder = $order->fresh() ?? $order;
        $service->updateStatus(
            $freshOrder,
            OrderStatus::DELIVERED,
            $freshOrder->rack_location,
            $validated['notes'] ?? 'Handed over at delivery.',
            $request->user()?->id
        );

        return redirect()->route('deliveries.index')
            ->with('status', "Order {$freshOrder->order_number} marked delivered.");
    }
}
