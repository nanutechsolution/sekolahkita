<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class UserPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function view(User $user, User $target): bool
    {
        if ($user->is($target)) {
            return true;
        }

        return $this->sameTenant($user, $target)
            && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function update(User $user, User $target): bool
    {
        return $this->view($user, $target)
            && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function delete(User $user, User $target): bool
    {
        return $this->view($user, $target) && ! $target->isSuperAdmin();
    }
}
