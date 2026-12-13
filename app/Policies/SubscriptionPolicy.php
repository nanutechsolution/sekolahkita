<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Subscription;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class SubscriptionPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin]);
    }

    public function view(User $user, Subscription $subscription): bool
    {
        return $user->isSuperAdmin()
            || ($user->role === Role::FoundationAdmin && (int) $user->foundation_id === (int) $subscription->foundation_id);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Subscription $subscription): bool
    {
        return $user->isSuperAdmin();
    }

    public function delete(User $user, Subscription $subscription): bool
    {
        return $user->isSuperAdmin();
    }
}
