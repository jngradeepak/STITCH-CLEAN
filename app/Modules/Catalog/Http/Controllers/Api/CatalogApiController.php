<?php

namespace App\Modules\Catalog\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreServiceCategoryRequest;
use App\Modules\Catalog\Http\Requests\StoreServiceRequest;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('catalog.manage') || $request->user()?->can('orders.create'), 403);

        $categories = ServiceCategory::query()
            ->where('is_active', true)
            ->with(['services' => fn ($q) => $q->where('status', 'active')->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json(['categories' => $categories]);
    }

    public function storeCategory(StoreServiceCategoryRequest $request): JsonResponse
    {
        $category = ServiceCategory::query()->create([
            'name' => $request->string('name')->toString(),
            'service_type' => $request->string('service_type')->toString(),
            'sort_order' => $request->integer('sort_order', 0),
            'is_active' => true,
        ]);

        return response()->json(['category' => $category], 201);
    }

    public function storeService(StoreServiceRequest $request): JsonResponse
    {
        $service = Service::query()->create([
            ...$request->validated(),
            'status' => 'active',
        ]);

        return response()->json(['service' => $service->load('category')], 201);
    }
}
