<?php

namespace App\Modules\WorkshopKarigar\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Modules\WorkshopKarigar\Http\Requests\AssignKarigarRequest;
use App\Modules\WorkshopKarigar\Http\Requests\CreditMonthlySalaryRequest;
use App\Modules\WorkshopKarigar\Http\Requests\RecordKarigarPayoutRequest;
use App\Modules\WorkshopKarigar\Http\Requests\ScanStageUpdateRequest;
use App\Modules\WorkshopKarigar\Models\KarigarAssignment;
use App\Modules\WorkshopKarigar\Services\WorkshopService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkshopApiController extends Controller
{
    public function board(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('workshop.view'), 403);

        $user = $request->user();
        $isKarigarOnly = $user?->role_type === UserRole::MASTER_KARIGAR->value && ! $user?->can('wages.manage');

        $items = OrderItem::query()
            ->with(['order.customer', 'assignments.karigar'])
            ->whereNotIn('status', [OrderStatus::DELIVERED->value, OrderStatus::CANCELLED->value])
            ->when(
                $isKarigarOnly,
                fn ($q) => $q->whereHas('assignments', fn ($aq) => $aq->where('karigar_id', $user->id))
            )
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json(['items' => $items]);
    }

    public function assign(AssignKarigarRequest $request, OrderItem $orderItem, WorkshopService $workshopService): JsonResponse
    {
        $assignment = $workshopService->assignItem(
            $orderItem,
            $request->integer('karigar_id'),
            $request->string('stage')->toString(),
            $request->filled('wage_amount') ? (float) $request->input('wage_amount') : null,
            $request->user()?->id
        );

        return response()->json(['assignment' => $assignment], 201);
    }

    public function complete(Request $request, KarigarAssignment $assignment, WorkshopService $workshopService): JsonResponse
    {
        $user = $request->user();
        $canComplete = $user?->can('wages.manage')
            || ($user?->can('workshop.update') && (int) $assignment->karigar_id === (int) $user->id);

        abort_unless($canComplete, 403);

        return response()->json([
            'assignment' => $workshopService->completeAssignment($assignment, $user?->id),
        ]);
    }

    public function scanStage(ScanStageUpdateRequest $request, WorkshopService $workshopService): JsonResponse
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

        return response()->json(['order_item' => $item]);
    }

    public function wages(Request $request, WorkshopService $workshopService): JsonResponse
    {
        abort_unless($request->user()?->can('wages.manage'), 403);

        return response()->json([
            'ledger' => $workshopService->karigarLedgerSummary(),
        ]);
    }

    public function storePayout(RecordKarigarPayoutRequest $request, WorkshopService $workshopService): JsonResponse
    {
        $payout = $workshopService->recordPayout(
            $request->integer('karigar_id'),
            $request->validated(),
            $request->user()?->id
        );

        return response()->json(['payout' => $payout], 201);
    }

    public function myWages(Request $request, WorkshopService $workshopService): JsonResponse
    {
        $statement = $workshopService->staffWageStatement((int) $request->user()?->id);
        abort_if($statement === null, 403);

        return response()->json(['statement' => $statement]);
    }

    public function creditMonthlySalary(CreditMonthlySalaryRequest $request, WorkshopService $workshopService): JsonResponse
    {
        $userId = $request->filled('user_id') ? $request->integer('user_id') : null;
        $absentDays = ($userId !== null && $request->filled('absent_days'))
            ? (float) $request->input('absent_days')
            : null;

        $credits = $workshopService->creditMonthlySalary(
            $request->string('salary_month')->toString(),
            $userId,
            $request->input('notes'),
            $request->user()?->id,
            $absentDays
        );

        return response()->json(['credits' => $credits], 201);
    }
}
