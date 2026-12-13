<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case TransferredOut = 'transferred_out';
    case Alumni = 'alumni';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::TransferredOut => 'Mutasi Keluar',
            self::Alumni => 'Alumni',
            self::Inactive => 'Tidak Aktif',
        };
    }
}
