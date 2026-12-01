<?php

namespace App\Modules\OrdersPOS\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\OrdersPOS\Enums\OrderStatus;
use App\Modules\OrdersPOS\Http\Requests\RecordPaymentRequest;
use App\Modules\OrdersPOS\Http\Requests\StoreOrderRequest;
use App\Modules\OrdersPOS\Http\Requests\UpdateOrderStatusRequest;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Services\OrderBookingService;
use App\Modules\OrdersPOS\Services\OrderStatusAndPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        $orders = Order::query()
            ->with(['customer', 'items'])
            ->search($request->string('q')->toString())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest('id')
            ->paginate(25);

        return response()->json($orders);
    }

    public function store(StoreOrderRequest $request, OrderBookingService $bookingService): JsonResponse
    {
        $photosByIndex = [];
        foreach (array_keys($request->input('items', [])) as $index) {
            $files = $request->file("items.{$index}.photos", []);
            if ($files !== []) {
                $photosByIndex[(int) $index] = $files;
            }
        }

        $order = $bookingService->book(
            $request->validated(),
            $request->user()?->id,
            $photosByIndex
        );

        return response()->json(['order' => $order], 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        abort_unless($request->user()?->can('orders.view'), 403);

        return response()->json([
            'order' => $order->load(['customer', 'branch', 'items.photos', 'payments', 'statusLogs']),
        ]);
    }

    public function recordPayment(
        RecordPaymentRequest $request,
        Order $order,
        OrderStatusAndPaymentService $service
    ): JsonResponse {
        $payment = $service->recordPayment($order, $request->validated(), $request->user()?->id);

        return response()->json([
            'payment' => $payment,
            'order' => $order->fresh(),
        ], 201);
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderStatusAndPaymentService $service
    ): JsonResponse {
        $updated = $service->updateStatus(
            $order,
            OrderStatus::from($request->string('status')->toString()),
            $request->input('rack_location'),
            $request->input('notes'),
            $request->user()?->id
        );

        return response()->json(['order' => $updated]);
    }
}
