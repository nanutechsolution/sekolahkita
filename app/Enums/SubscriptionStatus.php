<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Trial',
            self::Active => 'Aktif',
            self::PastDue => 'Jatuh Tempo',
            self::Suspended => 'Ditangguhkan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function isUsable(): bool
    {
        return $this === self::Trial || $this === self::Active;
    }
}
