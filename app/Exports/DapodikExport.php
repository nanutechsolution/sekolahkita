<?php

namespace App\Exports;

use App\Models\School;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Combined workbook resembling Dapodik-style extracts:
 * sheets Siswa | Guru | Rombongan Belajar.
 */
class DapodikExport implements WithMultipleSheets
{
    public function __construct(protected ?School $school = null) {}

    public function sheets(): array
    {
        return [
            'Siswa' => new StudentExport($this->school),
            'Guru' => new TeacherExport($this->school),
            'Rombongan Belajar' => new ClassExport($this->school),
        ];
    }
}
