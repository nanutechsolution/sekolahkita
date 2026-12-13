<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (TenantContext::isSuperAdmin()) {
            return;
        }

        $foundationId = TenantContext::foundationId();
        $schoolId = TenantContext::schoolId();

        if ($foundationId === null && $schoolId === null) {
            return;
        }

        $table = $model->getTable();
        $schoolScoped = $model->tenantSchoolScoped();

        if ($foundationId !== null) {
            $builder->where($table.'.foundation_id', $foundationId);
        }

        if ($schoolId !== null && $schoolScoped) {
            $builder->where($table.'.school_id', $schoolId);
        }
    }
}
