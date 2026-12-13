<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TeacherTemplateExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return ['nama', 'email', 'nip'];
    }

    public function array(): array
    {
        return [['Budi Santoso', 'budi@sekolah.id', '198001012006041001']];
    }
}
