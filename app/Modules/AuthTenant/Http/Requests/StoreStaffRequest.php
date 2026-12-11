<?php

namespace App\Modules\AuthTenant\Http\Requests;

use App\Modules\AuthTenant\Enums\UserRole;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffRequest extends FormRequest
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
        $assignableRoles = array_map(
            static fn (UserRole $role): string => $role->value,
            UserRole::shopAssignable()
        );

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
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
