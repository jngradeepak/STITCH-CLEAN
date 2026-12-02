<?php

namespace App\Modules\OrdersPOS\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Models\Order;
use Illuminate\View\View;

/**
 * Public QR-code order tracking page for customers (verified via HMAC token).
 */
class PublicOrderTrackingController extends Controller
{
    public function show(int $order, string $token): View
    {
        $orderModel = Order::withoutGlobalScopes()
            ->with(['company', 'branch', 'customer', 'items', 'statusLogs'])
            ->findOrFail($order);

        abort_unless(hash_equals($orderModel->trackingToken(), $token), 404);

        return view('orders.track', [
            'order' => $orderModel,
            'company' => $orderModel->company,
            'pipelineSteps' => [
                OrderStatus::BOOKED,
                OrderStatus::IN_CUTTING_SORTING,
                OrderStatus::IN_PROCESS,
                OrderStatus::TRIAL_READY,
                OrderStatus::FINISHING_IRONING,
                OrderStatus::READY_FOR_DELIVERY,
                OrderStatus::DELIVERED,
            ],
        ]);
    }
}
