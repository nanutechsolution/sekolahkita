<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Student;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class StudentPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($student->id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $student->id; }
        return $this->sameTenant($user, $student) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function update(User $user, Student $student): bool
    {
        return $this->sameTenant($user, $student) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }

    public function delete(User $user, Student $student): bool
    {
        return $this->sameTenant($user, $student) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator]);
    }
}
