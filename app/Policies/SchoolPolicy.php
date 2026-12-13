<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\School;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class SchoolPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->role->isStaff();
    }

    public function view(User $user, School $school): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if ($user->school_id) {
            return (int) $user->school_id === (int) $school->id;
        }

        return (int) $user->foundation_id === (int) $school->foundation_id;
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin]);
    }

    public function update(User $user, School $school): bool
    {
        return $this->view($user, $school)
            && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function delete(User $user, School $school): bool
    {
        return $user->isSuperAdmin();
    }
}
