<?php

namespace App\Support\Tenancy;

use Spatie\Permission\PermissionRegistrar;

/**
 * Holds the active tenant (company) and branch context for the current request lifecycle.
 */
class TenantContext
{
    private ?int $companyId = null;

    private ?int $branchId = null;

    public function setCompanyId(?int $companyId): void
    {
        $this->companyId = $companyId;

        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->setPermissionsTeamId($companyId ?? 0);
        }
    }

    public function companyId(): ?int
    {
        return $this->companyId;
    }

    public function setBranchId(?int $branchId): void
    {
        $this->branchId = $branchId;
    }

    public function branchId(): ?int
    {
        return $this->branchId;
    }

    public function hasCompany(): bool
    {
        return $this->companyId !== null;
    }

    public function clear(): void
    {
        $this->companyId = null;
        $this->branchId = null;

        if (app()->bound(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->setPermissionsTeamId(0);
        }
    }
}
