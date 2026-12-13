<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Payment;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class PaymentPolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($payment->student_id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $payment->student_id; }
        return $this->sameTenant($user, $payment) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::Treasurer, Role::Principal]);
    }

    public function update(User $user, Payment $payment): bool
    {
        return $this->sameTenant($user, $payment) && $this->hasAnyRole($user, [Role::Treasurer, Role::Principal]);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $this->sameTenant($user, $payment) && $this->hasAnyRole($user, [Role::Treasurer, Role::Principal]);
    }
}
