<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class AcademicYearPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function view(User $user, AcademicYear $academicYear): bool
    {
        return $this->sameTenant($user, $academicYear) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function update(User $user, AcademicYear $academicYear): bool
    {
        return $this->sameTenant($user, $academicYear) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function delete(User $user, AcademicYear $academicYear): bool
    {
        return $this->sameTenant($user, $academicYear) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }
}
