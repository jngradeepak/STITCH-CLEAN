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
                'wage_type' => $data['wage_type'] ?? ($role === UserRole::MASTER_KARIGAR ? 'piece_rate' : 'fixed'),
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

    public function toggleStatus(CompanyUser $membership): CompanyUser
    {
        $nextStatus = $membership->status === 'active' ? 'inactive' : 'active';

        $membership->update(['status' => $nextStatus]);
        $membership->user?->update(['status' => $nextStatus]);

        return $membership;
    }
}
