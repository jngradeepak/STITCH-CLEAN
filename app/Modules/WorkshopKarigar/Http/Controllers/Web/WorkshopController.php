<?php

namespace App\Modules\WorkshopKarigar\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Modules\WorkshopKarigar\Http\Requests\AssignKarigarRequest;
use App\Modules\WorkshopKarigar\Http\Requests\CreditMonthlySalaryRequest;
use App\Modules\WorkshopKarigar\Http\Requests\RecordKarigarPayoutRequest;
use App\Modules\WorkshopKarigar\Http\Requests\ScanStageUpdateRequest;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Modules\WorkshopKarigar\Models\KarigarPayout;
use App\Modules\WorkshopKarigar\Models\StaffSalaryCredit;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkshopController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        abort_unless($request->user()?->can('workshop.view'), 403);

        $user = $request->user();
        $isKarigarOnly = $user->role_type === UserRole::MASTER_KARIGAR->value && ! $user->can('wages.manage');
        $filterWorkerId = $request->filled('worker_id') ? $request->integer('worker_id') : null;
        $filterStatus = $request->string('job_status')->toString();
        $search = trim($request->string('q')->toString());

        $includeClosedHistory = in_array($filterStatus, ['completed', 'all'], true);

        $workshopItems = OrderItem::query()
            ->with(['order.customer', 'service', 'assignments.karigar', 'statusLogs.changedBy'])
            ->when(
                ! $includeClosedHistory,
                fn ($q) => $q->whereNotIn('status', [
                    OrderStatus::READY_FOR_DELIVERY->value,
                    OrderStatus::DELIVERED->value,
                    OrderStatus::CANCELLED->value,
                ]),
                fn ($q) => $q->where('status', '!=', OrderStatus::CANCELLED->value)
            )
            ->when(
                $isKarigarOnly,
                fn ($q) => $q->whereHas('assignments', fn ($aq) => $aq->where('karigar_id', $user->id))
            )
            ->when(
                ! $isKarigarOnly && $filterWorkerId !== null,
                fn ($q) => $q->whereHas('assignments', fn ($aq) => $aq->where('karigar_id', $filterWorkerId))
            )
            ->when($filterStatus === 'unassigned', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->whereDoesntHave('assignments')
                        ->orWhere('status', OrderStatus::REWORK->value);
                });
            })
            ->when($filterStatus === 'assigned', function ($q): void {
                $q->whereHas('assignments', fn ($aq) => $aq->where('status', '!=', 'completed'));
            })
            ->when($filterStatus === 'completed', function ($q): void {
                $q->whereHas('assignments', fn ($aq) => $aq->where('status', 'completed'))
                    ->whereDoesntHave('assignments', fn ($aq) => $aq->where('status', '!=', 'completed'));
            })
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('item_tag_code', 'like', "%{$search}%")
                        ->orWhere('garment_name', 'like', "%{$search}%")
                        ->orWhereHas('order', function ($oq) use ($search): void {
                            $oq->where('order_number', 'like', "%{$search}%")
                                ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$search}%"));
                        });
                });
            })
            ->latest('id')
            ->limit(60)
            ->get();

        $activeAssignmentsCount = KarigarAssignment::query()
            ->where('status', '!=', 'completed')
            ->when($isKarigarOnly, fn ($q) => $q->where('karigar_id', $user->id))
            ->when(! $isKarigarOnly && $filterWorkerId !== null, fn ($q) => $q->where('karigar_id', $filterWorkerId))
            ->count();

        $completedAssignmentsCount = KarigarAssignment::query()
            ->where('status', 'completed')
            ->when($isKarigarOnly, fn ($q) => $q->where('karigar_id', $user->id))
            ->when(! $isKarigarOnly && $filterWorkerId !== null, fn ($q) => $q->where('karigar_id', $filterWorkerId))
            ->count();

        $workers = CompanyUser::query()
            ->with('user')
            ->where('status', 'active')
            ->get();

        $workerWageTypes = $workers->mapWithKeys(fn (CompanyUser $w): array => [
            $w->user_id => $w->wage_type === 'piece_rate' ? 'Per Piece' : 'Monthly',
        ]);

        return view('workshop.index', [
            'workshopItems' => $workshopItems,
            'activeAssignmentsCount' => $activeAssignmentsCount,
            'completedAssignmentsCount' => $completedAssignmentsCount,
            'workers' => $workers,
            'workerWageTypes' => $workerWageTypes,
            'statuses' => OrderStatus::cases(),
            'currency' => Company::query()->whereKey($tenantContext->companyId())->value('currency') ?? 'INR',
            'isKarigarOnly' => $isKarigarOnly,
            'filters' => [
                'worker_id' => $filterWorkerId,
                'job_status' => $filterStatus,
                'q' => $search,
            ],
        ]);
    }

    public function assign(AssignKarigarRequest $request, OrderItem $orderItem, WorkshopService $workshopService): RedirectResponse
    {
        $workshopService->assignItem(
            $orderItem,
            $request->integer('karigar_id'),
            $request->string('stage')->toString(),
            $request->filled('wage_amount') ? (float) $request->input('wage_amount') : null,
            $request->user()?->id
        );

        return back()->with('status', "Assigned {$orderItem->item_tag_code} to worker.");
    }

    public function complete(Request $request, KarigarAssignment $assignment, WorkshopService $workshopService): RedirectResponse
    {
        $user = $request->user();
        $canComplete = $user?->can('wages.manage')
            || ($user?->can('workshop.update') && (int) $assignment->karigar_id === (int) $user->id);

        abort_unless($canComplete, 403);

        $workshopService->completeAssignment($assignment, $user?->id);

        return back()->with('status', 'Work marked completed and wage credited.');
    }

    public function scanStage(ScanStageUpdateRequest $request, WorkshopService $workshopService): RedirectResponse
    {
        $user = $request->user();
        $isKarigarOnly = $user?->role_type === UserRole::MASTER_KARIGAR->value
            && ! $user->can('orders.update_status')
            && ! $user->can('wages.manage');

        $item = $workshopService->scanAndAdvanceItem(
            $request->string('code')->toString(),
            OrderStatus::from($request->string('status')->toString()),
            $user?->id,
            $isKarigarOnly ? (int) $user->id : null
        );

        return back()->with('status', "Tag {$item->item_tag_code} moved to {$item->status}.");
    }

    public function wages(Request $request, WorkshopService $workshopService): View
    {
        abort_unless($request->user()?->can('wages.manage'), 403);

        $perPage = PaginatorHelper::resolvePerPage($request);
        $allWorkers = $workshopService->karigarLedgerSummary();

        return view('workshop.wages', [
            'ledger' => PaginatorHelper::paginateCollection($allWorkers, $perPage, $request),
            'allWorkers' => $allWorkers->where('is_active', true)->values(),
            'monthlyWorkers' => $allWorkers->where('is_active', true)->where('wage_type', 'monthly')->where('monthly_salary', '>', 0)->values(),
            'perPage' => $perPage,
            'recentPayouts' => KarigarPayout::query()->with('karigar')->latest('id')->limit(20)->get(),
            'recentSalaryCredits' => StaffSalaryCredit::query()->with('staffUser')->latest('id')->limit(15)->get(),
        ]);
    }

    public function myWages(Request $request, TenantContext $tenantContext, WorkshopService $workshopService): View
    {
        $user = $request->user();
        $statement = $workshopService->staffWageStatement((int) $user->id);
        abort_if($statement === null, 403);

        return view('workshop.my-wages', [
            'statement' => $statement,
            'currency' => Company::query()->whereKey($tenantContext->companyId())->value('currency') ?? 'INR',
        ]);
    }

    public function creditMonthlySalary(CreditMonthlySalaryRequest $request, WorkshopService $workshopService): RedirectResponse
    {
        $month = $request->string('salary_month')->toString();
        $userId = $request->filled('user_id') ? $request->integer('user_id') : null;
        $absentDays = ($userId !== null && $request->filled('absent_days'))
            ? (float) $request->input('absent_days')
            : null;

        $affected = $workshopService->creditMonthlySalary(
            $month,
            $userId,
            $request->input('notes'),
            $request->user()?->id,
            $absentDays
        );

        if ($affected->isEmpty()) {
            return redirect()->route('workshop.wages')
                ->with('status', "Monthly salary for {$month} is already credited (or no active monthly staff has salary set).");
        }

        if ($userId !== null && $absentDays !== null) {
            return redirect()->route('workshop.wages')
                ->with('status', "Updated monthly salary for {$month} ({$absentDays} absent day(s)).");
        }

        return redirect()->route('workshop.wages')
            ->with('status', "Credited monthly salary for {$month} to {$affected->count()} staff member(s).");
    }

    public function storePayout(RecordKarigarPayoutRequest $request, WorkshopService $workshopService): RedirectResponse
    {
        $workshopService->recordPayout(
            $request->integer('karigar_id'),
            $request->validated(),
            $request->user()?->id
        );

        return redirect()->route('workshop.wages')
            ->with('status', 'Karigar payout recorded.');
    }
}
