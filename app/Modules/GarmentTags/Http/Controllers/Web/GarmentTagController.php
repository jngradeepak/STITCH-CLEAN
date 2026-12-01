<?php

namespace App\Modules\GarmentTags\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\GarmentTags\Services\TagCodeGeneratorService;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GarmentTagController extends Controller
{
    public function printOrderTags(
        Request $request,
        Order $order,
        TenantContext $tenantContext,
        TagCodeGeneratorService $tagGenerator
    ): View {
        abort_unless($request->user()?->can('orders.view'), 403);

        $order->load(['customer', 'items']);
        $company = Company::query()->findOrFail($tenantContext->companyId());

        $tags = $order->items->map(function (OrderItem $item) use ($order, $tagGenerator): array {
            return [
                'item' => $item,
                'barcode_svg' => $tagGenerator->barcodeSvg($item->item_tag_code, 1.4, 32),
                'qr_svg' => $tagGenerator->qrSvg(route('tags.scan', ['code' => $item->item_tag_code]), 68),
                'order_number' => $order->order_number,
            ];
        });

        return view('tags.print', [
            'order' => $order,
            'company' => $company,
            'tags' => $tags,
        ]);
    }

    public function scanLookup(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('orders.view') || $request->user()?->can('workshop.view'), 403);

        $code = trim($request->string('code')->toString());

        if ($code === '') {
            return redirect()->route('orders.index')
                ->withErrors(['code' => 'Please scan or enter a garment tag code or order number.']);
        }

        $item = OrderItem::query()->where('item_tag_code', $code)->first();

        if ($item !== null) {
            return redirect()->route('orders.show', $item->order_id)
                ->with('status', "Matched garment tag {$item->item_tag_code} ({$item->garment_name}).");
        }

        $order = Order::query()->where('order_number', $code)->first();

        if ($order !== null) {
            return redirect()->route('orders.show', $order)
                ->with('status', "Matched order {$order->order_number}.");
        }

        return redirect()->route('orders.index', ['q' => $code])
            ->withErrors(['code' => "No garment tag or order found for '{$code}'."]);
    }
}
