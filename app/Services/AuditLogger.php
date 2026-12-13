<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditLogger
{
    public function log(string $action, ?Model $auditable = null, array $oldValues = [], array $newValues = [], ?User $user = null): void
    {
        try {
            $user ??= TenantContext::user();

            AuditLog::create([
                'user_id' => $user?->id,
                'foundation_id' => $auditable->foundation_id ?? $user?->foundation_id ?? TenantContext::foundationId(),
                'school_id' => $auditable->school_id ?? $user?->school_id ?? TenantContext::schoolId(),
                'action' => $action,
                'auditable_type' => $auditable ? $auditable::class : null,
                'auditable_id' => $auditable?->getKey(),
                'old_values' => $oldValues ?: null,
                'new_values' => $newValues ?: null,
                'ip_address' => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('AuditLogger gagal: '.$e->getMessage());
        }
    }
}
