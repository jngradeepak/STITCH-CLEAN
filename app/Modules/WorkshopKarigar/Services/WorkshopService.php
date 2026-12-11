<?php

namespace App\Modules\WorkshopKarigar\Services;

use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Modules\OrdersPOS\Models\OrderStatusLog;
use App\Modules\WhatsAppNotifications\Enums\NotificationEvent;
use App\Modules\WhatsAppNotifications\Services\WhatsAppDispatcherService;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Modules\WorkshopKarigar\Models\KarigarPayout;
use App\Modules\WorkshopKarigar\Models\StaffSalaryCredit;
use Carbon\Carbon;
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

        return DB::transaction(function () use ($item, $membership, $karigarId, $stage, $wageAmount, $actorId): KarigarAssignment {
            $item->loadMissing(['service', 'order']);

            if ($item->status === OrderStatus::CANCELLED->value || $item->order?->status === OrderStatus::CANCELLED->value) {
                throw ValidationException::withMessages([
                    'order_item' => ['Cannot assign workshop jobs on a cancelled order.'],
                ]);
            }

            $isPieceRate = $membership->wage_type === 'piece_rate';
            $resolvedWage = $isPieceRate
                ? ($wageAmount !== null
                    ? round($wageAmount, 2)
                    : round((float) ($item->service?->default_karigar_wage ?? 0) * $item->quantity, 2))
                : 0.0;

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
            } else {
                OrderStatusLog::query()->create([
                    'order_id' => $item->order_id,
                    'order_item_id' => $item->id,
                    'from_status' => $item->status,
                    'to_status' => $item->status,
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
                    'notes' => "Worker completed {$assignment->stage}.",
                ]);
            } else {
                OrderStatusLog::query()->create([
                    'order_id' => $item->order_id,
                    'order_item_id' => $item->id,
                    'from_status' => $previous,
                    'to_status' => $previous,
                    'changed_by' => $actorId,
                    'notes' => "Worker completed {$assignment->stage}.",
                ]);
            }

            return $assignment->fresh(['karigar', 'orderItem.order']);
        });
    }

    public function scanAndAdvanceItem(
        string $tagCode,
        OrderStatus $nextStatus,
        ?int $actorId = null,
        ?int $restrictedToKarigarId = null
    ): OrderItem {
        $item = OrderItem::query()->with('order')->where('item_tag_code', trim($tagCode))->first();

        if ($item === null) {
            throw ValidationException::withMessages([
                'code' => ["No garment item found with tag '{$tagCode}'."],
            ]);
        }

        if ($item->status === OrderStatus::CANCELLED->value || $item->order?->status === OrderStatus::CANCELLED->value) {
            throw ValidationException::withMessages([
                'code' => ['Cannot update stage for a cancelled order.'],
            ]);
        }

        if (
            $restrictedToKarigarId !== null
            && ! $item->assignments()->where('karigar_id', $restrictedToKarigarId)->exists()
        ) {
            throw ValidationException::withMessages([
                'code' => ["Tag '{$item->item_tag_code}' is not assigned to your workshop queue."],
            ]);
        }

        $previousOrderStatus = $item->order?->status;

        $updated = DB::transaction(function () use ($item, $nextStatus, $actorId): OrderItem {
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

            return $item->fresh(['order.customer', 'assignments.karigar']);
        });

        if ($updated->order !== null && $updated->order->status !== $previousOrderStatus) {
            $event = NotificationEvent::fromOrderStatus($updated->order->statusEnum());
            if ($event !== null) {
                app(WhatsAppDispatcherService::class)->notifyOrderEvent($updated->order, $event);
            }
        }

        return $updated;
    }

    /**
     * @param  array{amount: numeric-string|float|int, payment_mode: string, paid_at?: ?string, notes?: ?string}  $data
     */
    public function recordPayout(int $karigarId, array $data, ?int $actorId = null): KarigarPayout
    {
        $membership = CompanyUser::query()->where('user_id', $karigarId)->first();

        if ($membership === null) {
            throw ValidationException::withMessages([
                'karigar_id' => ['Selected worker does not belong to this shop.'],
            ]);
        }

        $paidAt = ! empty($data['paid_at'])
            ? Carbon::parse((string) $data['paid_at'])->setTimeFrom(now())
            : now();

        return KarigarPayout::query()->create([
            'karigar_id' => $karigarId,
            'amount' => round((float) $data['amount'], 2),
            'payment_mode' => $data['payment_mode'],
            'notes' => $data['notes'] ?? null,
            'paid_at' => $paidAt,
            'recorded_by' => $actorId,
        ]);
    }

    /**
     * Automatically ensures every active Monthly staff member (with monthly_salary > 0)
     * has a salary credit entry for the current month.
     *
     * @return Collection<int, StaffSalaryCredit>
     */
    public function ensureCurrentMonthSalariesCredited(?int $actorId = null): Collection
    {
        return $this->creditMonthlySalary(now()->format('Y-m'), null, null, $actorId, null);
    }

    /**
     * @return array{base_salary: float, working_days: int, absent_days: float, deduction_amount: float, net_amount: float}
     */
    public function calculateMonthlySalaryBreakdown(float $baseSalary, string $salaryMonth, float $absentDays = 0.0): array
    {
        $workingDays = Carbon::createFromFormat('!Y-m', $salaryMonth)->daysInMonth;
        $clampedAbsent = min((float) $workingDays, max(0.0, round($absentDays, 2)));
        $deduction = $clampedAbsent > 0
            ? round(($baseSalary / $workingDays) * $clampedAbsent, 2)
            : 0.0;
        $netAmount = round(max(0.0, $baseSalary - $deduction), 2);

        return [
            'base_salary' => round($baseSalary, 2),
            'working_days' => $workingDays,
            'absent_days' => $clampedAbsent,
            'deduction_amount' => $deduction,
            'net_amount' => $netAmount,
        ];
    }

    /**
     * @return Collection<int, StaffSalaryCredit>
     */
    public function creditMonthlySalary(
        string $salaryMonth,
        ?int $userId = null,
        ?string $notes = null,
        ?int $actorId = null,
        ?float $absentDays = null
    ): Collection {
        $membersQuery = CompanyUser::query()
            ->where('status', 'active')
            ->where('wage_type', 'monthly')
            ->where('monthly_salary', '>', 0);

        if ($userId !== null) {
            $member = (clone $membersQuery)->where('user_id', $userId)->first();

            if ($member === null) {
                throw ValidationException::withMessages([
                    'user_id' => ['Selected staff member must be active, on Monthly wage mode, and have a monthly salary above 0.'],
                ]);
            }

            $members = collect([$member]);
        } else {
            $members = $membersQuery->get();
        }

        if ($members->isEmpty()) {
            return collect();
        }

        return DB::transaction(function () use ($members, $userId, $salaryMonth, $notes, $actorId, $absentDays): Collection {
            $existingByUser = StaffSalaryCredit::query()
                ->where('salary_month', $salaryMonth)
                ->whereIn('user_id', $members->pluck('user_id')->all())
                ->get()
                ->keyBy('user_id');

            $affected = collect();

            foreach ($members as $member) {
                /** @var StaffSalaryCredit|null $existing */
                $existing = $existingByUser->get($member->user_id);
                $baseSalary = $existing ? (float) $existing->base_salary : (float) $member->monthly_salary;

                if ($existing !== null) {
                    if ($userId !== null && $absentDays !== null) {
                        $breakdown = $this->calculateMonthlySalaryBreakdown($baseSalary, $salaryMonth, $absentDays);

                        $existing->update([
                            'working_days' => $breakdown['working_days'],
                            'absent_days' => $breakdown['absent_days'],
                            'deduction_amount' => $breakdown['deduction_amount'],
                            'amount' => $breakdown['net_amount'],
                            'notes' => $notes ?: $existing->notes,
                            'credited_by' => $actorId ?? $existing->credited_by,
                        ]);

                        $affected->push($existing->fresh('staffUser'));
                    }

                    continue;
                }

                $breakdown = $this->calculateMonthlySalaryBreakdown(
                    (float) $member->monthly_salary,
                    $salaryMonth,
                    $userId !== null ? (float) ($absentDays ?? 0.0) : 0.0
                );

                $credit = StaffSalaryCredit::query()->create([
                    'user_id' => $member->user_id,
                    'salary_month' => $salaryMonth,
                    'base_salary' => $breakdown['base_salary'],
                    'working_days' => $breakdown['working_days'],
                    'absent_days' => $breakdown['absent_days'],
                    'deduction_amount' => $breakdown['deduction_amount'],
                    'amount' => $breakdown['net_amount'],
                    'notes' => $notes ?: "Monthly salary for {$salaryMonth}",
                    'credited_by' => $actorId,
                    'credited_at' => now(),
                ]);

                $affected->push($credit->load('staffUser'));
            }

            return $affected;
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    public function staffWageStatement(int $userId): ?array
    {
        $member = CompanyUser::query()
            ->with(['user', 'branch'])
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->first();

        if ($member === null) {
            return null;
        }

        $assignments = KarigarAssignment::query()
            ->with(['orderItem.order'])
            ->where('karigar_id', $userId)
            ->latest('id')
            ->get();

        $salaryCredits = StaffSalaryCredit::query()
            ->where('user_id', $userId)
            ->orderByDesc('salary_month')
            ->latest('id')
            ->get();

        $payouts = KarigarPayout::query()
            ->where('karigar_id', $userId)
            ->latest('paid_at')
            ->latest('id')
            ->get();

        $isPieceRate = $member->wage_type === 'piece_rate';
        $pendingTasks = $assignments->where('status', '!=', 'completed')->count();
        $completed = $assignments->where('status', 'completed');
        $completedPieces = (int) $completed->sum(fn (KarigarAssignment $a): int => $a->orderItem?->quantity ?? 1);
        $pieceWages = $isPieceRate ? round((float) $completed->sum('wage_amount'), 2) : 0.0;
        $monthlyCredited = $isPieceRate ? 0.0 : round((float) $salaryCredits->sum('amount'), 2);
        $earnedWages = $isPieceRate ? $pieceWages : $monthlyCredited;
        $paidAmount = round((float) $payouts->sum('amount'), 2);

        return [
            'member' => $member,
            'wage_type' => $member->wage_type === 'piece_rate' ? 'piece_rate' : 'monthly',
            'wage_label' => $member->wageLabel(),
            'monthly_salary' => round((float) $member->monthly_salary, 2),
            'pending_tasks' => $pendingTasks,
            'completed_pieces' => $completedPieces,
            'piece_wages' => $pieceWages,
            'monthly_credited' => $monthlyCredited,
            'earned_wages' => $earnedWages,
            'paid_amount' => $paidAmount,
            'net_payable' => round($earnedWages - $paidAmount, 2),
            'salary_credits' => $salaryCredits,
            'assignments' => $assignments,
            'payouts' => $payouts,
        ];
    }

    /**
     * @return Collection<int, array{
     *     user_id: int,
     *     name: string,
     *     phone: ?string,
     *     role_name: string,
     *     wage_type: string,
     *     wage_label: string,
     *     monthly_salary: float,
     *     pending_tasks: int,
     *     completed_pieces: int,
     *     piece_wages: float,
     *     monthly_credited: float,
     *     earned_wages: float,
     *     paid_amount: float,
     *     net_payable: float,
     *     last_paid_at: ?string,
     *     last_credit_month: ?string,
     *     last_completed_at: ?string,
     * }>
     */
    public function karigarLedgerSummary(): Collection
    {
        $workers = CompanyUser::query()
            ->with('user')
            ->get();

        $assignments = KarigarAssignment::query()
            ->with('orderItem')
            ->get()
            ->groupBy('karigar_id');

        $salaryCredits = StaffSalaryCredit::query()
            ->get()
            ->groupBy('user_id');

        $payouts = KarigarPayout::query()
            ->get()
            ->groupBy('karigar_id');

        return $workers->map(function (CompanyUser $member) use ($assignments, $salaryCredits, $payouts): array {
            $workerAssignments = $assignments->get($member->user_id, collect());
            $workerCredits = $salaryCredits->get($member->user_id, collect());
            $workerPayouts = $payouts->get($member->user_id, collect());

            $isPieceRate = $member->wage_type === 'piece_rate';
            $pendingTasks = $workerAssignments->where('status', '!=', 'completed')->count();
            $completed = $workerAssignments->where('status', 'completed');
            $completedPieces = (int) $completed->sum(fn (KarigarAssignment $a): int => $a->orderItem?->quantity ?? 1);
            $pieceWages = $isPieceRate ? round((float) $completed->sum('wage_amount'), 2) : 0.0;
            $monthlyCredited = $isPieceRate ? 0.0 : round((float) $workerCredits->sum('amount'), 2);
            $earnedWages = $isPieceRate ? $pieceWages : $monthlyCredited;
            $paidAmount = round((float) $workerPayouts->sum('amount'), 2);
            $lastPaidAt = $workerPayouts->sortByDesc('paid_at')->first()?->paid_at?->format('d M Y');
            $lastCreditMonth = $isPieceRate ? null : $workerCredits->sortByDesc('salary_month')->first()?->salary_month;
            $lastCompletedAt = $completed->sortByDesc('completed_at')->first()?->completed_at?->format('d M Y');

            return [
                'user_id' => $member->user_id,
                'name' => $member->user?->name ?? 'Worker',
                'phone' => $member->user?->phone,
                'role_name' => $member->role_name,
                'is_active' => $member->status === 'active',
                'wage_type' => $isPieceRate ? 'piece_rate' : 'monthly',
                'wage_label' => $member->wageLabel(),
                'monthly_salary' => round((float) $member->monthly_salary, 2),
                'pending_tasks' => $pendingTasks,
                'completed_pieces' => $completedPieces,
                'piece_wages' => $pieceWages,
                'monthly_credited' => $monthlyCredited,
                'earned_wages' => $earnedWages,
                'paid_amount' => $paidAmount,
                'net_payable' => round($earnedWages - $paidAmount, 2),
                'last_paid_at' => $lastPaidAt,
                'last_credit_month' => $lastCreditMonth,
                'last_completed_at' => $lastCompletedAt,
            ];
        })->filter(function (array $row): bool {
            $hasActivity = $row['earned_wages'] > 0
                || $row['paid_amount'] > 0
                || $row['pending_tasks'] > 0;

            if (! $row['is_active']) {
                return $hasActivity;
            }

            if ($row['role_name'] !== UserRole::SHOP_OWNER->value) {
                return true;
            }

            return $row['monthly_salary'] > 0 || $hasActivity;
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
