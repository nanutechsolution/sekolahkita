<?php

namespace App\Observers;

use App\Models\School;
use App\Models\Student;
use App\Services\SubscriptionService;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

/**
 * Enforces plan quotas (max schools / max students) for writes made by
 * authenticated users or inside an explicit tenant context (imports, jobs).
 * Unauthenticated factory/seed writes without a context are not blocked.
 */
class PlanLimitObserver
{
    public function creatingSchool(Model $school): void
    {
        if (! $this->shouldEnforce()) {
            return;
        }
        $foundationId = (int) ($school->foundation_id ?: TenantContext::foundationId() ?: 0);
        if ($foundationId > 0) {
            app(SubscriptionService::class)->assertCanAddSchool($foundationId);
        }
    }

    public function creatingStudent(Student $student): void
    {
        if (! $this->shouldEnforce()) {
            return;
        }
        $foundationId = (int) ($student->foundation_id ?: TenantContext::foundationId() ?: 0);
        if ($foundationId > 0) {
            app(SubscriptionService::class)->assertCanAddStudent($foundationId);
        }
    }

    protected function shouldEnforce(): bool
    {
        return TenantContext::user() !== null || TenantContext::hasExplicitContext();
    }
}
