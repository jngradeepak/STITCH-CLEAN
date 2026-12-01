<?php

namespace App\Modules\WorkshopKarigar\Services;

use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Modules\OrdersPOS\Models\OrderStatusLog;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Modules\WorkshopKarigar\Models\KarigarPayout;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Coordinates garment assignments, barcode stage transitions, and karigar piece-rate wages.
 */
class WorkshopService
{
    public function assignItem(
        OrderItem $item,
        int $karigarId,
        string $stage = 'stitching',
        ?float $wageAmount = null,
        ?int $actorId = null
    ): KarigarAssignment {
        $membership = CompanyUser::query()
            ->where('user_id', $karigarId)
            ->where('status', 'active')
            ->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'karigar_id' => ['Selected worker is not an active member of this shop.'],
            ]);
        }

        return DB::transaction(function () use ($item, $karigarId, $stage, $wageAmount, $actorId): KarigarAssignment {
            $item->loadMissing(['service', 'order']);

            $resolvedWage = $wageAmount !== null
                ? round($wageAmount, 2)
                : round((float) ($item->service?->default_karigar_wage ?? 0) * $item->quantity, 2);

            $assignment = KarigarAssignment::query()->create([
                'order_item_id' => $item->id,
                'karigar_id' => $karigarId,
                'stage' => $stage,
                'wage_amount' => $resolvedWage,
                'status' => 'assigned',
                'assigned_at' => now(),
            ]);

            if (in_array($item->status, [OrderStatus::BOOKED->value, OrderStatus::IN_CUTTING_SORTING->value], true)) {
                $previous = $item->status;
                $item->update(['status' => OrderStatus::IN_PROCESS->value]);
                $item->order->update(['status' => OrderStatus::IN_PROCESS->value]);

                OrderStatusLog::query()->create([
                    'order_id' => $item->order_id,
                    'order_item_id' => $item->id,
                    'from_status' => $previous,
                    'to_status' => OrderStatus::IN_PROCESS->value,
                    'changed_by' => $actorId,
                    'notes' => "Assigned for {$stage}.",
                ]);
            }

            return $assignment->load(['karigar', 'orderItem.order']);
        });
    }

    public function completeAssignment(KarigarAssignment $assignment, ?int $actorId = null): KarigarAssignment
    {
        return DB::transaction(function () use ($assignment, $actorId): KarigarAssignment {
            if ($assignment->status === 'completed') {
                return $assignment->load(['karigar', 'orderItem.order']);
            }

            $assignment->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            $item = $assignment->orderItem()->with('order')->firstOrFail();
            $previous = $item->status;

            if ($previous === OrderStatus::IN_PROCESS->value || $previous === OrderStatus::BOOKED->value) {
                $item->update(['status' => OrderStatus::FINISHING_IRONING->value]);
                $this->syncOrderStatusFromItems($item);

                OrderStatusLog::query()->create([
                    'order_id' => $item->order_id,
                    'order_item_id' => $item->id,
                    'from_status' => $previous,
                    'to_status' => OrderStatus::FINISHING_IRONING->value,
                    'changed_by' => $actorId,
                    'notes' => "Karigar completed {$assignment->stage}.",
                ]);
            }

            return $assignment->fresh(['karigar', 'orderItem.order']);
        });
    }

    public function scanAndAdvanceItem(string $tagCode, OrderStatus $nextStatus, ?int $actorId = null): OrderItem
    {
        $item = OrderItem::query()->with('order')->where('item_tag_code', trim($tagCode))->first();

        if ($item === null) {
            throw ValidationException::withMessages([
                'code' => ["No garment item found with tag '{$tagCode}'."],
            ]);
        }

        return DB::transaction(function () use ($item, $nextStatus, $actorId): OrderItem {
            $previous = $item->status;
            $item->update(['status' => $nextStatus->value]);
            $this->syncOrderStatusFromItems($item);

            OrderStatusLog::query()->create([
                'order_id' => $item->order_id,
                'order_item_id' => $item->id,
                'from_status' => $previous,
                'to_status' => $nextStatus->value,
                'changed_by' => $actorId,
                'notes' => "Barcode scan update for {$item->item_tag_code}.",
            ]);

            return $item->fresh(['order', 'assignments.karigar']);
        });
    }

    /**
     * @param  array{amount: numeric-string|float|int, payment_mode: string, notes?: ?string}  $data
     */
    public function recordPayout(int $karigarId, array $data, ?int $actorId = null): KarigarPayout
    {
        $membership = CompanyUser::query()->where('user_id', $karigarId)->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'karigar_id' => ['Selected worker does not belong to this shop.'],
            ]);
        }

        return KarigarPayout::query()->create([
            'karigar_id' => $karigarId,
            'amount' => round((float) $data['amount'], 2),
            'payment_mode' => $data['payment_mode'],
            'notes' => $data['notes'] ?? null,
            'paid_at' => now(),
            'recorded_by' => $actorId,
        ]);
    }

    /**
     * @return Collection<int, array{
     *     user_id: int,
     *     name: string,
     *     phone: ?string,
     *     role_name: string,
     *     pending_tasks: int,
     *     completed_pieces: int,
     *     earned_wages: float,
     *     paid_amount: float,
     *     net_payable: float,
     * }>
     */
    public function karigarLedgerSummary(): Collection
    {
        $workers = CompanyUser::query()
            ->with('user')
            ->where('status', 'active')
            ->get();

        $assignments = KarigarAssignment::query()
            ->with('orderItem')
            ->get()
            ->groupBy('karigar_id');

        $payouts = KarigarPayout::query()
            ->get()
            ->groupBy('karigar_id');

        return $workers->map(function (CompanyUser $member) use ($assignments, $payouts): array {
            $workerAssignments = $assignments->get($member->user_id, collect());
            $workerPayouts = $payouts->get($member->user_id, collect());

            $pendingTasks = $workerAssignments->where('status', '!=', 'completed')->count();
            $completed = $workerAssignments->where('status', 'completed');
            $completedPieces = (int) $completed->sum(fn (KarigarAssignment $a): int => $a->orderItem?->quantity ?? 1);
            $earnedWages = round((float) $completed->sum('wage_amount'), 2);
            $paidAmount = round((float) $workerPayouts->sum('amount'), 2);

            return [
                'user_id' => $member->user_id,
                'name' => $member->user?->name ?? 'Worker',
                'phone' => $member->user?->phone,
                'role_name' => $member->role_name,
                'pending_tasks' => $pendingTasks,
                'completed_pieces' => $completedPieces,
                'earned_wages' => $earnedWages,
                'paid_amount' => $paidAmount,
                'net_payable' => round($earnedWages - $paidAmount, 2),
            ];
        })->values();
    }

    private function syncOrderStatusFromItems(OrderItem $item): void
    {
        $order = $item->order()->with('items')->first();

        if ($order === null) {
            return;
        }

        $statuses = $order->items->pluck('status')->unique()->values();

        if ($statuses->count() === 1) {
            $order->update(['status' => $statuses->first()]);
        } elseif ($statuses->contains(OrderStatus::IN_PROCESS->value)) {
            $order->update(['status' => OrderStatus::IN_PROCESS->value]);
        }
    }
}
