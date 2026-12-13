<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Subject;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class SubjectPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function view(User $user, Subject $subject): bool
    {
        return $this->sameTenant($user, $subject) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function update(User $user, Subject $subject): bool
    {
        return $this->sameTenant($user, $subject) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function delete(User $user, Subject $subject): bool
    {
        return $this->sameTenant($user, $subject) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }
}
