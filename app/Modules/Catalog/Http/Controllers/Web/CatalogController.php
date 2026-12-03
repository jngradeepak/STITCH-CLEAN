<?php

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreServiceCategoryRequest;
use App\Modules\Catalog\Http\Requests\StoreServiceRequest;
use App\Modules\Catalog\Models\Service;
use App\Modules\Catalog\Models\ServiceCategory;
use App\Modules\Catalog\Services\DefaultCatalogSeederService;
use App\Modules\OrdersPOS\Models\OrderItem;
use App\Support\Pagination\PaginatorHelper;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('catalog.manage') || $request->user()?->can('orders.create'), 403);

        $perPage = PaginatorHelper::resolvePerPage($request, 10);

        $categories = ServiceCategory::query()
            ->with(['services' => fn ($q) => $q->orderBy('name')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        $allCategories = ServiceCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('catalog.index', [
            'categories' => $categories,
            'allCategories' => $allCategories,
            'perPage' => $perPage,
        ]);
    }

    public function storeCategory(StoreServiceCategoryRequest $request): RedirectResponse
    {
        ServiceCategory::query()->create([
            'name' => $request->string('name')->toString(),
            'service_type' => $request->string('service_type')->toString(),
            'sort_order' => $request->integer('sort_order', 0),
            'is_active' => true,
        ]);

        return redirect()->route('catalog.index')
            ->with('status', 'Service category created.');
    }

    public function storeService(StoreServiceRequest $request): RedirectResponse
    {
        Service::query()->create([
            ...$request->validated(),
            'status' => 'active',
        ]);

        return redirect()->route('catalog.index')
            ->with('status', 'Service added to catalog.');
    }

    public function updateService(StoreServiceRequest $request, Service $service): RedirectResponse
    {
        $service->update($request->validated());

        return redirect()->route('catalog.index')
            ->with('status', "Service {$service->name} updated.");
    }

    public function destroyService(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()?->can('catalog.manage'), 403);

        if (OrderItem::query()->where('service_id', $service->id)->exists()) {
            return back()->withErrors([
                'service' => 'Cannot delete a service used in existing orders. Mark it Inactive instead.',
            ]);
        }

        $serviceName = $service->name;
        $service->delete();

        return redirect()->route('catalog.index')
            ->with('status', "Service {$serviceName} deleted.");
    }

    public function toggleService(Request $request, Service $service): RedirectResponse
    {
        abort_unless($request->user()?->can('catalog.manage'), 403);

        $service->update([
            'status' => $service->status === 'active' ? 'inactive' : 'active',
        ]);

        return back()->with('status', 'Service status updated.');
    }

    public function seedDefaults(Request $request, TenantContext $tenantContext, DefaultCatalogSeederService $seeder): RedirectResponse
    {
        abort_unless($request->user()?->can('catalog.manage'), 403);

        $seeder->seedForCompany((int) $tenantContext->companyId());

        return redirect()->route('catalog.index')
            ->with('status', 'Default tailoring and dry-cleaning services loaded.');
    }
}
