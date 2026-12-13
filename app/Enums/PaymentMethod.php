<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case VirtualAccount = 'va';
    case Qris = 'qris';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tunai di Loket',
            self::VirtualAccount => 'Virtual Account',
            self::Qris => 'QRIS',
        };
    }
}
