<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class SchoolClassPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function view(User $user, SchoolClass $schoolClass): bool
    {
        return $this->sameTenant($user, $schoolClass) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $this->sameTenant($user, $schoolClass) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return $this->sameTenant($user, $schoolClass) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }
}
