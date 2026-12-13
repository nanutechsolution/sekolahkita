<?php

namespace App\Exports;

use App\Models\School;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StudentExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected ?School $school = null) {}

    public function collection()
    {
        return Student::query()
            ->when($this->school, fn ($q) => $q->where('school_id', $this->school->id))
            ->with(['schoolClass', 'academicYear'])
            ->orderBy('name')
            ->get();
    }

    public function headings(): array
    {
        return ['NIS', 'NISN', 'Nama', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Kelas', 'Tahun Ajaran', 'Nama Orang Tua', 'HP Orang Tua', 'Status'];
    }

    public function map($student): array
    {
        return [
            $student->nis,
            $student->nisn,
            $student->name,
            $student->gender,
            $student->birth_place,
            $student->birth_date?->toDateString(),
            $student->schoolClass?->name,
            $student->academicYear?->name,
            $student->parent_name,
            $student->parent_phone,
            $student->status->label(),
        ];
    }
}
