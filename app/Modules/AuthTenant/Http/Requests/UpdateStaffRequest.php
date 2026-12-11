<?php

namespace App\Modules\AuthTenant\Http\Requests;

use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\CompanyUser;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('staff.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = app(TenantContext::class)->companyId();
        /** @var CompanyUser|null $membership */
        $membership = $this->route('membership');
        $assignableRoles = array_map(
            static fn (UserRole $role): string => $role->value,
            UserRole::shopAssignable()
        );

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($membership?->user_id),
            ],
            'phone' => [
                'required',
                'string',
                'max:25',
                Rule::unique('users', 'phone')->ignore($membership?->user_id),
            ],
            'password' => ['nullable', 'string', 'min:8'],
            'role_name' => ['required', Rule::in($assignableRoles)],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', $companyId),
            ],
            'wage_type' => ['required', Rule::in(['monthly', 'piece_rate'])],
            'monthly_salary' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ];
    }
}
