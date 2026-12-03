<?php

namespace App\Modules\AuthTenant\Services;

use App\Models\User;
use App\Modules\AuthTenant\Enums\UserRole;
use App\Modules\AuthTenant\Models\Branch;
use App\Modules\AuthTenant\Models\CompanyUser;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Manages staff, counter managers, karigars, and delivery users within a tenant.
 */
class StaffManagementService
{
    public function __construct(
        private readonly RoleSeederService $roleSeeder,
    ) {}

    /**
     * @param  array{
     *     name: string,
     *     email: string,
     *     phone: string,
     *     password: string,
     *     role_name: string,
     *     branch_id?: ?int,
     *     wage_type?: string,
     *     monthly_salary?: numeric-string|float|int|null,
     * }  $data
     */
    public function addStaffMember(int $companyId, array $data): CompanyUser
    {
        return DB::transaction(function () use ($companyId, $data): CompanyUser {
            $this->roleSeeder->seedForCompany($companyId);

            $branchId = $data['branch_id'] ?? Branch::query()
                ->where('company_id', $companyId)
                ->where('is_default', true)
                ->value('id');

            $role = UserRole::from($data['role_name']);
            $wageType = $data['wage_type'] ?? ($role === UserRole::MASTER_KARIGAR ? 'piece_rate' : 'monthly');
            $monthlySalary = $wageType === 'monthly'
                ? round((float) ($data['monthly_salary'] ?? 0), 2)
                : 0.0;

            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role_type' => $role->value,
                'status' => 'active',
                'current_company_id' => $companyId,
            ]);

            $membership = CompanyUser::query()->create([
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'user_id' => $user->id,
                'role_name' => $role->value,
                'wage_type' => $wageType,
                'monthly_salary' => $monthlySalary,
                'status' => 'active',
            ]);

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($companyId);

            try {
                $user->assignRole($role->value);
            } finally {
                $registrar->setPermissionsTeamId($previousTeamId);
            }

            return $membership->load(['user', 'branch']);
        });
    }

    /**
     * @param  array{
     *     name: string,
     *     email: string,
     *     phone: string,
     *     password?: ?string,
     *     role_name: string,
     *     branch_id?: int|string|null,
     *     wage_type: string,
     *     monthly_salary?: numeric-string|float|int|null,
     * }  $data
     */
    public function updateStaffMember(CompanyUser $membership, array $data): CompanyUser
    {
        return DB::transaction(function () use ($membership, $data): CompanyUser {
            $companyId = (int) $membership->company_id;
            $this->roleSeeder->seedForCompany($companyId);

            $role = UserRole::from($data['role_name']);
            $user = $membership->user()->firstOrFail();

            $userPayload = [
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'role_type' => $role->value,
            ];

            if (! empty($data['password'])) {
                $userPayload['password'] = $data['password'];
            }

            $user->update($userPayload);

            $branchId = ! empty($data['branch_id']) ? (int) $data['branch_id'] : null;
            $wageType = $data['wage_type'];
            $monthlySalary = $wageType === 'monthly'
                ? round((float) ($data['monthly_salary'] ?? 0), 2)
                : 0.0;

            $membership->update([
                'branch_id' => $branchId,
                'role_name' => $role->value,
                'wage_type' => $wageType,
                'monthly_salary' => $monthlySalary,
            ]);

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($companyId);

            try {
                $user->syncRoles([$role->value]);
            } finally {
                $registrar->setPermissionsTeamId($previousTeamId);
            }

            return $membership->fresh(['user', 'branch']);
        });
    }

    public function toggleStatus(CompanyUser $membership): CompanyUser
    {
        $nextStatus = $membership->status === 'active' ? 'inactive' : 'active';

        $membership->update(['status' => $nextStatus]);
        $membership->user?->update(['status' => $nextStatus]);

        return $membership;
    }
}
