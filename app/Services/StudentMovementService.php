<?php

namespace App\Services;

use App\Enums\StudentStatus;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentHistory;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

/** Class promotion, transfers (mutasi), and graduation (alumni). */
class StudentMovementService
{
    public function promote(Student $student, SchoolClass $newClass, ?int $newAcademicYearId = null, ?string $notes = null): void
    {
        DB::transaction(function () use ($student, $newClass, $newAcademicYearId, $notes) {
            $this->recordHistory($student, 'promoted', $newClass, $newAcademicYearId ?? $newClass->academic_year_id, $notes);
            $student->update([
                'class_id' => $newClass->id,
                'academic_year_id' => $newAcademicYearId ?? $newClass->academic_year_id,
                'status' => StudentStatus::Active,
            ]);
        });
    }

    public function transferOut(Student $student, ?string $notes = null): void
    {
        DB::transaction(function () use ($student, $notes) {
            $this->recordHistory($student, 'transferred_out', $student->schoolClass, $student->academic_year_id, $notes);
            $student->update(['status' => StudentStatus::TransferredOut]);
        });
    }

    public function graduate(Student $student, ?string $notes = null): void
    {
        DB::transaction(function () use ($student, $notes) {
            $this->recordHistory($student, 'graduated', $student->schoolClass, $student->academic_year_id, $notes);
            $student->update(['status' => StudentStatus::Alumni]);
        });
    }

    /** Transfer between classes inside the same school (mutasi internal). */
    public function moveClass(Student $student, SchoolClass $newClass, ?string $notes = null): void
    {
        DB::transaction(function () use ($student, $newClass, $notes) {
            $this->recordHistory($student, 'moved_class', $newClass, $newClass->academic_year_id, $notes);
            $student->update([
                'class_id' => $newClass->id,
                'academic_year_id' => $newClass->academic_year_id,
                'status' => StudentStatus::Active,
            ]);
        });
    }

    /** Transfer to another school (possibly another foundation). */
    public function transferToSchool(Student $student, School $destination, ?SchoolClass $newClass = null, ?string $notes = null): void
    {
        $originFoundation = $student->foundation_id;
        $originSchool = $student->school_id;

        DB::transaction(function () use ($student, $destination, $newClass, $notes, $originFoundation, $originSchool) {
            $this->recordHistory($student, 'transferred_out', $student->schoolClass, $student->academic_year_id,
                trim(($notes ?? '').' Tujuan: '.$destination->name.' (ID '.$destination->id.')'));

            $student->update([
                'foundation_id' => $destination->foundation_id,
                'school_id' => $destination->id,
                'class_id' => $newClass?->id,
                'academic_year_id' => $newClass?->academic_year_id ?? $student->academic_year_id,
                'status' => StudentStatus::Active,
            ]);

            TenantContext::run($destination->foundation_id, $destination->id, function () use ($student, $newClass, $notes) {
                StudentHistory::create([
                    'foundation_id' => $student->foundation_id,
                    'school_id' => $student->school_id,
                    'student_id' => $student->id,
                    'class_id' => $newClass?->id,
                    'academic_year_id' => $newClass?->academic_year_id,
                    'action' => 'transferred_in',
                    'notes' => $notes,
                    'occurred_at' => now()->toDateString(),
                ]);
            });

            // Consent records stay with the student record (PDP audit trail).
            unset($originFoundation, $originSchool);
        });
    }

    protected function recordHistory(Student $student, string $action, ?SchoolClass $class, ?int $academicYearId, ?string $notes): void
    {
        StudentHistory::create([
            'foundation_id' => $student->foundation_id,
            'school_id' => $student->school_id,
            'student_id' => $student->id,
            'class_id' => $class?->id,
            'academic_year_id' => $academicYearId,
            'action' => $action,
            'notes' => $notes,
            'occurred_at' => now()->toDateString(),
        ]);
    }
}
