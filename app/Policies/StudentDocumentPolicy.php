<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\StudentDocument;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class StudentDocumentPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->role->isStaff();
    }

    public function view(User $user, StudentDocument $document): bool
    {
        if ($user->role === Role::Parent) {
            return $user->guardianStudents()->whereKey($document->student_id)->exists();
        }
        if ($user->role === Role::Student) {
            return (int) $user->ownStudent?->id === (int) $document->student_id;
        }

        return $this->sameTenant($user, $document)
            && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::HomeroomTeacher]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::Operator, Role::Principal, Role::FoundationAdmin, Role::HomeroomTeacher]);
    }

    public function update(User $user, StudentDocument $document): bool
    {
        return false;
    }

    public function delete(User $user, StudentDocument $document): bool
    {
        return $this->sameTenant($user, $document)
            && $this->hasAnyRole($user, [Role::Principal, Role::FoundationAdmin]);
    }
}
