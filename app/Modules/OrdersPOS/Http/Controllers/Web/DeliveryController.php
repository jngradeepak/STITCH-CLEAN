<?php

namespace App\Modules\OrdersPOS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderStatusLog;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Unified order & delivery management desk with assignment, status updates, and payment collection.
 */
class DeliveryController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        $user = $request->user();
        $hasDeliveryManage = $user?->can('delivery.manage') ?? false;
        $hasAssignedOrders = $user !== null && Order::query()->where('assigned_to', $user->id)->exists();

        abort_unless($hasDeliveryManage || $hasAssignedOrders, 403);

        $canManageAllOrders = $user?->can('staff.manage') || $user?->can('shop.manage');
        $isAssignedOnlyUser = ! $canManageAllOrders;

        $search = trim($request->string('q')->toString());
        $statusFilter = $request->string('status')->toString();
        $assignedFilter = $request->string('assigned_to')->toString();
        $perPage = PaginatorHelper::resolvePerPage($request);
        $company = Company::query()->findOrFail($tenantContext->companyId());

        $baseQuery = Order::query()
            ->when($isAssignedOnlyUser, function ($query) use ($user, $hasDeliveryManage): void {
                $query->where(function ($sub) use ($user, $hasDeliveryManage): void {
                    $sub->where('assigned_to', $user->id);

                    if ($hasDeliveryManage) {
                        $sub->orWhere(function ($unassignedReady): void {
                            $unassignedReady->whereNull('assigned_to')
                                ->where('status', OrderStatus::READY_FOR_DELIVERY->value);
                        });
                    }
                });
            });

        $orders = (clone $baseQuery)
            ->with(['customer', 'branch', 'items', 'assignedTo', 'statusLogs.changedBy'])
            ->search($search)
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when(! $isAssignedOnlyUser && $assignedFilter === 'unassigned', fn ($q) => $q->whereNull('assigned_to'))
            ->when(! $isAssignedOnlyUser && $assignedFilter === 'me', fn ($q) => $q->where('assigned_to', $user?->id))
            ->when(
                ! $isAssignedOnlyUser && is_numeric($assignedFilter) && (int) $assignedFilter > 0,
                fn ($q) => $q->where('assigned_to', (int) $assignedFilter)
            )
            ->orderByRaw("CASE WHEN status = 'ready_for_delivery' THEN 0 WHEN status IN ('delivered', 'cancelled') THEN 2 ELSE 1 END")
            ->orderBy('delivery_date')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $readyCount = (clone $baseQuery)->where('status', OrderStatus::READY_FOR_DELIVERY->value)->count();
        $assignedCount = (clone $baseQuery)->whereNotNull('assigned_to')
            ->whereNotIn('status', [OrderStatus::DELIVERED->value, OrderStatus::CANCELLED->value])
            ->count();
        $deliveredTodayCount = (clone $baseQuery)->where('status', OrderStatus::DELIVERED->value)
            ->whereDate('updated_at', today())
            ->count();

        $staffMembers = CompanyUser::query()
            ->with('user')
            ->where('status', 'active')
            ->get()
            ->sortBy(fn (CompanyUser $m): string => ($m->role_name === UserRole::DELIVERY_STAFF->value ? '0_' : '1_') . ($m->user?->name ?? ''))
            ->values();

        return view('deliveries.index', [
            'company' => $company,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'assignedFilter' => $assignedFilter,
            'perPage' => $perPage,
            'orders' => $orders,
            'staffMembers' => $staffMembers,
            'statuses' => OrderStatus::cases(),
            'canManageAllOrders' => $canManageAllOrders,
            'readyCount' => $readyCount,
            'assignedCount' => $assignedCount,
            'deliveredTodayCount' => $deliveredTodayCount,
        ]);
    }

    public function assign(Request $request, Order $order): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->can('delivery.manage') || $user?->can('orders.update_status'), 403);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $assigneeId = ! empty($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
        $assigneeName = null;

        if ($assigneeId !== null) {
            $member = CompanyUser::query()
                ->with('user')
                ->where('user_id', $assigneeId)
                ->where('status', 'active')
                ->first();

            if ($member === null) {
                throw ValidationException::withMessages([
                    'assigned_to' => ['Selected person is not an active member of this shop.'],
                ]);
            }

            $assigneeName = $member->user?->name ?? User::query()->whereKey($assigneeId)->value('name');
        }

        $order->update([
            'assigned_to' => $assigneeId,
            'assigned_at' => $assigneeId !== null ? now() : null,
        ]);

        $noteText = trim((string) ($validated['notes'] ?? ''));
        $logNote = $assigneeId !== null
            ? 'Assigned to ' . $assigneeName . ($noteText !== '' ? ": {$noteText}" : '.')
            : 'Order unassigned' . ($noteText !== '' ? ": {$noteText}" : '.');

        OrderStatusLog::query()->create([
            'order_id' => $order->id,
            'from_status' => $order->status,
            'to_status' => $order->status,
            'changed_by' => $user?->id,
            'notes' => $logNote,
        ]);

        return redirect()->route('deliveries.index')
            ->with('status', $assigneeId !== null
                ? "Order {$order->order_number} assigned to {$assigneeName}."
                : "Order {$order->order_number} unassigned.");
    }

    public function updateStatus(
        Request $request,
        Order $order,
        OrderStatusAndPaymentService $service
    ): RedirectResponse {
        $user = $request->user();
        $canManageAll = $user?->can('staff.manage') || $user?->can('shop.manage');
        $isAssignedToMe = $user !== null && (int) $order->assigned_to === (int) $user->id;
        $isUnassignedReadyForDeliveryUser = ($user?->can('delivery.manage') ?? false)
            && $order->assigned_to === null
            && $order->status === OrderStatus::READY_FOR_DELIVERY->value;

        abort_unless($canManageAll || $isAssignedToMe || $isUnassignedReadyForDeliveryUser, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'rack_location' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $nextStatus = OrderStatus::from($validated['status']);
        $service->updateStatus(
            $order,
            $nextStatus,
            $validated['rack_location'] ?? null,
            $validated['notes'] ?? null,
            $user?->id
        );

        return redirect()->route('deliveries.index')
            ->with('status', "Order {$order->order_number} updated to {$nextStatus->label()}.");
    }

    public function completeDelivery(
        Request $request,
        Order $order,
        OrderStatusAndPaymentService $service
    ): RedirectResponse {
        $user = $request->user();
        $canComplete = ($user?->can('delivery.manage') ?? false)
            || ($user !== null && (int) $order->assigned_to === (int) $user->id);

        abort_unless($canComplete, 403);

        if ($order->status === OrderStatus::CANCELLED->value) {
            return back()->withErrors(['order' => 'Cannot mark a cancelled order as delivered.']);
        }

        $validated = $request->validate([
            'collect_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'payment_mode' => ['nullable', 'in:cash,upi,card,bank'],
            'transaction_ref' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $collectAmount = round((float) ($validated['collect_amount'] ?? 0), 2);
        if ($collectAmount > 0) {
            abort_unless($user?->can('payments.collect') || (int) $order->assigned_to === (int) $user?->id, 403);

            $service->recordPayment($order, [
                'amount' => $collectAmount,
                'payment_mode' => $validated['payment_mode'] ?? 'cash',
                'transaction_ref' => $validated['transaction_ref'] ?? null,
            ], $user?->id);
        }

        $freshOrder = $order->fresh() ?? $order;
        $service->updateStatus(
            $freshOrder,
            OrderStatus::DELIVERED,
            $freshOrder->rack_location,
            $validated['notes'] ?? 'Handed over at delivery.',
            $user?->id
        );

        return redirect()->route('deliveries.index')
            ->with('status', "Order {$freshOrder->order_number} marked delivered.");
    }
}
