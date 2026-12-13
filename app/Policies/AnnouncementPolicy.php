<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class AnnouncementPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher])
            || $user->role === Role::Parent || $user->role === Role::Student;
    }

    public function view(User $user, Announcement $announcement): bool
    {
        if (! $this->sameTenant($user, $announcement)) {
            return false;
        }
        if ($user->role === Role::Parent) {
            return in_array($announcement->audience, ['all', 'parent'], true);
        }
        if ($user->role === Role::Student) {
            return in_array($announcement->audience, ['all', 'student'], true);
        }

        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Teacher, Role::HomeroomTeacher]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::Principal, Role::Operator, Role::FoundationAdmin]);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $this->sameTenant($user, $announcement)
            && $this->hasAnyRole($user, [Role::Principal, Role::Operator, Role::FoundationAdmin]);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
