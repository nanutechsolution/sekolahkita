<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\TuitionSetting;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class TuitionSettingPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function view(User $user, TuitionSetting $tuitionSetting): bool
    {
        return $this->sameTenant($user, $tuitionSetting) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function update(User $user, TuitionSetting $tuitionSetting): bool
    {
        return $this->sameTenant($user, $tuitionSetting) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function delete(User $user, TuitionSetting $tuitionSetting): bool
    {
        return $this->sameTenant($user, $tuitionSetting) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }
}
