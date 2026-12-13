<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\StudentCardService;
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

    protected function authorizeStudentView(Request $request, Student $student): void
    {
        $user = $request->user();
        $allowed = $user->isSuperAdmin()
            || ($user->role === Role::Parent && $user->guardianStudents()->whereKey($student->id)->exists())
            || ($user->role === Role::Student && (int) $user->ownStudent?->id === (int) $student->id)
            || ($user->role->isStaff() && $user->can('view', $student));
        abort_unless($allowed, 403);
    }

    public function downloadCard(Request $request, Student $student, StudentCardService $cards)
    {
        $this->authorizeStudentView($request, $student);
        $student->load(['schoolClass', 'academicYear', 'school']);

        $pdf = Pdf::loadView('pdf.kartu-siswa', [
            'student' => $student,
            'qrCode' => $cards->qrDataUri($student),
        ])->setPaper([0, 0, 420, 260]);

        return $pdf->download('kartu-siswa-'.$student->id.'.pdf');
    }

    public function downloadCardClass(Request $request, SchoolClass $class, StudentCardService $cards)
    {
        $user = $request->user();
        abort_unless($user->role->isStaff() && $user->can('view', $class), 403);

        $cardsData = $class->students()->where('status', 'active')->orderBy('name')->get()
            ->map(fn ($student) => [
                'student' => $student->load(['schoolClass', 'academicYear', 'school']),
                'qrCode' => $cards->qrDataUri($student),
            ])->all();

        $pdf = Pdf::loadView('pdf.kartu-kelas', ['cards' => $cardsData, 'class' => $class])->setPaper('a4');

        return $pdf->download('kartu-kelas-'.$class->id.'.pdf');
    }

    public function downloadTranscript(Request $request, Student $student)
    {
        $this->authorizeStudentView($request, $student);
        $student->load(['schoolClass', 'academicYear', 'school']);

        $grades = $student->grades()->with(['subject', 'academicYear'])->orderBy('academic_year_id')->orderBy('semester')->orderBy('subject_id')->get();
        $groups = $grades->groupBy(fn ($g) => ($g->academicYear?->name ?? 'Tanpa Tahun').'|'.$g->semester)
            ->map(fn ($rows) => [
                'year' => $rows->first()->academicYear?->name ?? '-',
                'semester' => $rows->first()->semester,
                'average' => round($rows->avg('score'), 1),
                'grades' => $rows,
            ])->values()->all();

        $pdf = Pdf::loadView('pdf.transkrip', [
            'student' => $student,
            'groups' => $groups,
            'school' => $student->school,
        ])->setPaper('a4');

        return $pdf->download('transkrip-'.$student->id.'.pdf');
    }

    /** Mass report PDF: one combined PDF with a page per student of a class. */
    public function downloadClass(Request $request, SchoolClass $class, int $semester = 1)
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
