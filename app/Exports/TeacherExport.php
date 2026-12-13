<?php

namespace App\Exports;

use App\Models\School;
use App\Models\Teacher;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class TeacherExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected ?School $school = null) {}

    public function collection()
    {
        return Teacher::query()
            ->with('user')
            ->when($this->school, fn ($q) => $q->where('school_id', $this->school->id))
            ->orderBy('name')
            ->get();
    }

    public function headings(): array
    {
        return ['NIP', 'Nama Guru', 'Email Akun', 'Sekolah'];
    }

    public function map($teacher): array
    {
        return [
            $teacher->nip,
            $teacher->name,
            $teacher->user?->email,
            $teacher->school?->name,
        ];
    }
}
