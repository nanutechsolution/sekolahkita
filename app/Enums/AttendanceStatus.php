<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Sick = 'sick';
    case Permission = 'permission';
    case Absent = 'absent';
    case Late = 'late';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Sick => 'Sakit',
            self::Permission => 'Izin',
            self::Absent => 'Alpa',
            self::Late => 'Terlambat',
        };
    }

    public function shouldNotifyParent(): bool
    {
        return $this !== self::Present;
    }
}
