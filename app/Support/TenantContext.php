<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves the current tenant (foundation/school) from the authenticated
 * user, or from an explicit binding set by webhooks/jobs/console commands.
 */
class TenantContext
{
    /** @var array{foundation_id: int|null, school_id: int|null}|null */
    protected static ?array $explicit = null;

    public static function set(?int $foundationId, ?int $schoolId): void
    {
        static::$explicit = ['foundation_id' => $foundationId, 'school_id' => $schoolId];
    }

    public static function clear(): void
    {
        static::$explicit = null;
    }

    public static function user(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public static function foundationId(): ?int
    {
        if (static::$explicit !== null) {
            return static::$explicit['foundation_id'];
        }

        return static::user()?->foundation_id;
    }

    public static function schoolId(): ?int
    {
        if (static::$explicit !== null) {
            return static::$explicit['school_id'];
        }

        return static::user()?->school_id;
    }

    public static function isSuperAdmin(): bool
    {
        return static::user()?->isSuperAdmin() ?? false;
    }

    /** Run a callback scoped to a specific tenant (webhooks, jobs, seeders). */
    public static function run(?int $foundationId, ?int $schoolId, callable $callback): mixed
    {
        $previous = static::$explicit;
        static::set($foundationId, $schoolId);
        try {
            return $callback();
        } finally {
            static::$explicit = $previous;
        }
    }
}
