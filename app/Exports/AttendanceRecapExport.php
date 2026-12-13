<?php

namespace App\Exports;

use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class AttendanceRecapExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        protected SchoolClass $schoolClass,
        protected string $startDate,
        protected string $endDate,
    ) {}

    public function collection()
    {
        return Student::query()
            ->where('class_id', $this->schoolClass->id)
            ->orderBy('name')
            ->get();
    }

    public function headings(): array
    {
        return ['Nama Siswa', 'NISN', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Terlambat', 'Total Tercatat'];
    }

    public function map($student): array
    {
        $counts = Attendance::query()
            ->where('student_id', $student->id)
            ->whereDate('date', '>=', $this->startDate)
            ->whereDate('date', '<=', $this->endDate)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $present = (int) ($counts['present'] ?? 0);

        return [
            $student->name,
            $student->nisn,
            $present,
            (int) ($counts['sick'] ?? 0),
            (int) ($counts['permission'] ?? 0),
            (int) ($counts['absent'] ?? 0),
            (int) ($counts['late'] ?? 0),
            (int) $counts->sum(),
        ];
    }
}
