<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportCardController extends Controller
{
    public function download(Request $request, Student $student, int $semester = 1)
    {
        $user = $request->user();
        $allowed = $user->isSuperAdmin()
            || ($user->role === Role::Parent && $user->guardianStudents()->whereKey($student->id)->exists())
            || ($user->role === Role::Student && (int) $user->ownStudent?->id === (int) $student->id)
            || ($user->role->isStaff() && $user->can('view', $student));
        abort_unless($allowed, 403);

        $student->load(['schoolClass', 'academicYear', 'school']);
        $grades = $student->grades()->with('subject')->where('semester', $semester)->orderBy('subject_id')->get();
        $average = $grades->isNotEmpty() ? round($grades->avg('score'), 1) : 0;

        $pdf = Pdf::loadView('pdf.rapor', [
            'student' => $student,
            'grades' => $grades,
            'semester' => $semester,
            'average' => $average,
            'school' => $student->school,
        ])->setPaper('a4');

        return $pdf->download('rapor-'.$student->id.'-semester-'.$semester.'.pdf');
    }

    /** Mass report PDF: one combined PDF with a page per student of a class. */
    public function downloadClass(Request $request, \App\Models\SchoolClass $class, int $semester = 1)
    {
        $user = $request->user();
        abort_unless($user->role->isStaff() && $user->can('view', $class), 403);

        $class->load(['academicYear', 'school', 'homeroomTeacher']);
        $students = $class->students()->where('status', 'active')->orderBy('name')->get();

        $reports = $students->map(function ($student) use ($semester) {
            $student->load(['schoolClass.homeroomTeacher', 'academicYear', 'school']);
            $grades = $student->grades()->with('subject')->where('semester', $semester)->orderBy('subject_id')->get();

            return [
                'student' => $student,
                'grades' => $grades,
                'semester' => $semester,
                'average' => $grades->isNotEmpty() ? round($grades->avg('score'), 1) : 0,
                'school' => $student->school,
            ];
        })->all();

        $pdf = Pdf::loadView('pdf.rapor-kelas', [
            'reports' => $reports,
            'class' => $class,
            'semester' => $semester,
        ])->setPaper('a4');

        return $pdf->download('rapor-kelas-'.$class->id.'-semester-'.$semester.'.pdf');
    }
}
