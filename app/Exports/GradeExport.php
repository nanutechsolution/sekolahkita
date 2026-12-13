<?php

namespace App\Exports;

use App\Models\Grade;
use App\Models\SchoolClass;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class GradeExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        protected ?SchoolClass $schoolClass = null,
        protected int $semester = 1,
    ) {}

    public function collection()
    {
        return Grade::query()
            ->with(['student.schoolClass', 'subject', 'school'])
            ->when($this->schoolClass, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('class_id', $this->schoolClass->id)))
            ->where('semester', $this->semester)
            ->orderBy('student_id')
            ->get();
    }

    public function headings(): array
    {
        return ['Nama Siswa', 'NISN', 'Kelas', 'Mata Pelajaran', 'Semester', 'Nilai Pengetahuan', 'Nilai Keterampilan', 'Nilai Akhir', 'Predikat'];
    }

    public function map($grade): array
    {
        return [
            $grade->student?->name,
            $grade->student?->nisn,
            $grade->student?->schoolClass?->name,
            $grade->subject?->name,
            $grade->semester,
            $grade->knowledge_score,
            $grade->skill_score,
            $grade->score,
            $grade->predicate(),
        ];
    }
}
