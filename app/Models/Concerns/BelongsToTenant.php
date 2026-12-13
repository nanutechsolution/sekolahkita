<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Applies the global tenant scope and auto-fills foundation_id/school_id
 * on creation from the current tenant context.
 */
trait BelongsToTenant
{
    public function tenantSchoolScoped(): bool
    {
        return property_exists($this, 'tenantSchoolScoped') ? $this->tenantSchoolScoped : true;
    }

    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            if (TenantContext::isSuperAdmin()) {
                return;
            }
            // Force tenant ids from the authenticated context — never trust
            // form input for foundation_id/school_id of a non-super user.
            if (TenantContext::foundationId()) {
                $model->foundation_id = TenantContext::foundationId();
            }
            if ($model->tenantSchoolScoped() && TenantContext::schoolId()) {
                $model->school_id = TenantContext::schoolId();
            }
        });
    }
}
