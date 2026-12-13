<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Foundation;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class FoundationPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Foundation $foundation): bool
    {
        return $user->isSuperAdmin()
            || ($user->role === Role::FoundationAdmin && (int) $user->foundation_id === (int) $foundation->id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Foundation $foundation): bool
    {
        return $this->view($user, $foundation);
    }

    public function delete(User $user, Foundation $foundation): bool
    {
        return $user->isSuperAdmin();
    }
}
