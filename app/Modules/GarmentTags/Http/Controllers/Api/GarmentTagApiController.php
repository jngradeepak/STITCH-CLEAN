<?php

namespace App\Modules\GarmentTags\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GarmentTagApiController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('orders.view') || $request->user()?->can('workshop.view'), 403);

        $code = trim($request->string('code')->toString());

        if ($code === '') {
            return response()->json(['message' => 'Tag code is required.'], 422);
        }

        $item = OrderItem::query()->with(['order.customer', 'photos'])->where('item_tag_code', $code)->first();

        if ($item !== null) {
            return response()->json([
                'matched_by' => 'item_tag_code',
                'order_item' => $item,
                'order' => $item->order,
            ]);
        }

        $order = Order::query()->with(['customer', 'items'])->where('order_number', $code)->first();

        if ($order !== null) {
            return response()->json([
                'matched_by' => 'order_number',
                'order_item' => null,
                'order' => $order,
            ]);
        }

        return response()->json(['message' => 'Tag or order not found.'], 404);
    }
}
