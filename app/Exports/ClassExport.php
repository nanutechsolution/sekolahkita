<?php

namespace App\Exports;

use App\Models\School;
use App\Models\SchoolClass;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ClassExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected ?School $school = null) {}

    public function collection()
    {
        return SchoolClass::query()
            ->with(['academicYear', 'homeroomTeacher', 'students'])
            ->when($this->school, fn ($q) => $q->where('school_id', $this->school->id))
            ->orderBy('name')
            ->get();
    }

    public function headings(): array
    {
        return ['Nama Kelas', 'Tingkat', 'Tahun Ajaran', 'Wali Kelas', 'Kapasitas', 'Jumlah Siswa'];
    }

    public function map($class): array
    {
        return [
            $class->name,
            $class->level,
            $class->academicYear?->name,
            $class->homeroomTeacher?->name,
            $class->capacity,
            $class->students->count(),
        ];
    }
}
