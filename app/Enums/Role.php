<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case FoundationAdmin = 'foundation_admin';
    case Principal = 'principal';
    case Operator = 'operator';
    case Teacher = 'teacher';
    case HomeroomTeacher = 'homeroom_teacher';
    case Treasurer = 'treasurer';
    case Parent = 'parent';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::FoundationAdmin => 'Admin Yayasan',
            self::Principal => 'Kepala Sekolah',
            self::Operator => 'Operator',
            self::Teacher => 'Guru',
            self::HomeroomTeacher => 'Wali Kelas',
            self::Treasurer => 'Bendahara',
            self::Parent => 'Orang Tua',
            self::Student => 'Siswa',
        };
    }

    /** Roles that may enter the staff (Filament) panel. */
    public function isStaff(): bool
    {
        return $this !== self::Parent && $this !== self::Student;
    }

    /** Roles that must complete 2FA TOTP setup before using the panel. */
    public function requiresTwoFactor(): bool
    {
        return in_array($this, [self::FoundationAdmin, self::Principal, self::Treasurer], true);
    }

    /** @return array<int,string> */
    public static function labels(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
