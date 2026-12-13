<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class AuditLogPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal]);
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $this->sameTenant($user, $auditLog) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal]);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }
}
