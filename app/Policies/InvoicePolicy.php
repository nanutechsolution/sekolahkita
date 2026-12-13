<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Invoice;
use App\Models\User;
use App\Policies\Concerns\TenantAuthorization;

class InvoicePolicy
{
    use TenantAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Treasurer]);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->role === Role::Parent) { return $user->guardianStudents()->whereKey($invoice->student_id)->exists(); }
        if ($user->role === Role::Student) { return (int) $user->ownStudent?->id === (int) $invoice->student_id; }
        return $this->sameTenant($user, $invoice) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Operator, Role::Treasurer]);
    }

    public function create(User $user): bool
    {
        return $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->sameTenant($user, $invoice) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->sameTenant($user, $invoice) && $this->hasAnyRole($user, [Role::FoundationAdmin, Role::Principal, Role::Treasurer]);
    }
}
