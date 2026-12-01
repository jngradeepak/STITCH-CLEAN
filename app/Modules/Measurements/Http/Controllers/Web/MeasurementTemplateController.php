<?php

namespace App\Modules\Measurements\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Measurements\Http\Requests\StoreMeasurementTemplateRequest;
use App\Modules\Measurements\Models\MeasurementTemplate;
use App\Modules\Measurements\Services\DefaultTemplateSeederService;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MeasurementTemplateController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('measurements.manage'), 403);

        return view('measurements.templates', [
            'templates' => MeasurementTemplate::query()->orderBy('garment_name')->get(),
        ]);
    }

    public function store(StoreMeasurementTemplateRequest $request): RedirectResponse
    {
        $fields = $request->parsedFields();

        if ($fields === []) {
            return back()->withErrors(['fields' => 'Please enter at least one measurement field.'])->withInput();
        }

        MeasurementTemplate::query()->create([
            'garment_name' => $request->string('garment_name')->toString(),
            'category' => $request->string('category')->toString(),
            'unit' => $request->string('unit')->toString(),
            'fields_json' => $fields,
            'is_active' => true,
        ]);

        return redirect()->route('measurements.templates.index')
            ->with('status', 'Measurement template created.');
    }

    public function seedDefaults(Request $request, TenantContext $tenantContext, DefaultTemplateSeederService $seeder): RedirectResponse
    {
        abort_unless($request->user()?->can('measurements.manage'), 403);

        $seeder->seedForCompany((int) $tenantContext->companyId());

        return redirect()->route('measurements.templates.index')
            ->with('status', 'Default tailoring templates loaded.');
    }

    public function toggle(Request $request, MeasurementTemplate $template): RedirectResponse
    {
        abort_unless($request->user()?->can('measurements.manage'), 403);

        $template->update(['is_active' => ! $template->is_active]);

        return back()->with('status', 'Template status updated.');
    }
}
