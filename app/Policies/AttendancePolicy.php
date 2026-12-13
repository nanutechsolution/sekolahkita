<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Attendance;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class AttendancePolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher, Role::Treasurer]);
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($attendance->student_id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $attendance->student_id; }
        return $this->sameTenant($user, $attendance) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator]);
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $this->sameTenant($user, $attendance) && $this->hasAnyRole($user, [Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator]);
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return $this->sameTenant($user, $attendance) && $this->hasAnyRole($user, [Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator]);
    }
}
