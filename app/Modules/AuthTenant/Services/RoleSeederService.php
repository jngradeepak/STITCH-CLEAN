<?php

namespace App\Modules\AuthTenant\Services;

use App\Modules\AuthTenant\Enums\UserRole;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Ensures permissions and tenant-scoped roles exist for a shop/company.
 */
class RoleSeederService
{
    public function ensureGlobalPermissions(): void
    {
        foreach (UserRole::allPermissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    public function seedForCompany(int $companyId): void
    {
        $this->ensureGlobalPermissions();

        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($companyId);

        try {
            foreach (UserRole::shopAssignable() as $roleEnum) {
                $role = Role::query()->firstOrCreate([
                    'name' => $roleEnum->value,
                    'guard_name' => 'web',
                    'company_id' => $companyId,
                ]);

                $role->syncPermissions($roleEnum->defaultPermissions());
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }
}
