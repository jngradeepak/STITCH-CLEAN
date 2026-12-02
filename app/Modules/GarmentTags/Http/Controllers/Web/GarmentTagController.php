<?php

namespace App\Modules\GarmentTags\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\AuthTenant\Models\Company;
use App\Modules\GarmentTags\Services\TagCodeGeneratorService;
use App\Modules\OrdersPOS\Models\Order;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Support\Tenancy\TenantContext;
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
                'qr_svg' => $tagGenerator->qrSvg(route('orders.show', $order), 68),
                'order_number' => $order->order_number,
            ];
        });

        return view('tags.print', [
            'order' => $order,
            'company' => $company,
            'tags' => $tags,
        ]);
    }
}
