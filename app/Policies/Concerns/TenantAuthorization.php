<?php

namespace App\Policies\Concerns;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait TenantAuthorization
{
    /** Foundation/school match check. Super admin bypasses. */
    protected function sameTenant(User $user, ?Model $model = null): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        if ($model === null) {
            return true;
        }

        if (! empty($model->foundation_id) && $user->foundation_id && (int) $model->foundation_id !== (int) $user->foundation_id) {
            return false;
        }

        if (! empty($model->school_id) && $user->school_id && (int) $model->school_id !== (int) $user->school_id) {
            return false;
        }

        // Foundation admins are not bound to a single school.
        if ($user->role === Role::FoundationAdmin && empty($model->school_id)) {
            return true;
        }

        return true;
    }

    protected function hasAnyRole(User $user, array $roles): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return in_array($user->role, $roles, true);
    }
}
