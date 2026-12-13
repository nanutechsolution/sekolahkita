<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum Bayar',
            self::Partial => 'Cicilan',
            self::Paid => 'Lunas',
            self::Overdue => 'Tunggakan',
            self::Cancelled => 'Dibatalkan',
        };
    }
}
