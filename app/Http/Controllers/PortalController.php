<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Student;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    /** Students the current portal user may view. */
    protected function visibleStudents(Request $request)
    {
        $user = $request->user();
        if ($user->role === Role::Student) {
            return Student::whereKey($user->ownStudent?->id)->with(['schoolClass', 'academicYear', 'school'])->get();
        }

        return $user->guardianStudents()->with(['schoolClass', 'academicYear', 'school'])->get();
    }

    protected function resolveStudent(Request $request, ?int $studentId): ?Student
    {
        $students = $this->visibleStudents($request);
        if ($studentId) {
            return $students->firstWhere('id', $studentId);
        }

        return $students->first();
    }

    public function dashboard(Request $request)
    {
        $student = $this->resolveStudent($request, null);
        if (! $student) {
            abort(403, 'Akun ini belum terhubung ke siswa. Hubungi operator sekolah.');
        }

        $invoices = $student->invoices()->latest('period')->limit(6)->get();
        $attendances = $student->attendances()->latest('date')->limit(7)->get();
        $grades = $student->grades()->with('subject')->latest('semester')->get();
        $average = $grades->isNotEmpty() ? round($grades->avg('score'), 1) : null;
        $audiences = $request->user()->role === Role::Student ? ['all', 'student'] : ['all', 'parent'];
        $announcements = Announcement::query()
            ->where('school_id', $student->school_id)
            ->whereIn('audience', $audiences)
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('published_at')
            ->limit(5)
            ->get();

        return view('portal.dashboard', compact('student', 'invoices', 'attendances', 'grades', 'average', 'announcements'));
    }

    public function invoices(Request $request)
    {
        $student = $this->resolveStudent($request, $request->integer('student_id') ?: null);
        abort_if(! $student, 404);

        $invoices = $student->invoices()->with('payments')->orderByDesc('period')->get();

        return view('portal.invoices', [
            'student' => $student,
            'students' => $this->visibleStudents($request),
            'invoices' => $invoices,
        ]);
    }

    public function grades(Request $request)
    {
        $student = $this->resolveStudent($request, $request->integer('student_id') ?: null);
        abort_if(! $student, 404);

        $semester = $request->integer('semester') ?: 1;
        $grades = $student->grades()->with('subject')
            ->where('semester', $semester)
            ->orderBy('subject_id')
            ->get();

        return view('portal.grades', [
            'student' => $student,
            'students' => $this->visibleStudents($request),
            'grades' => $grades,
            'semester' => $semester,
            'average' => $grades->isNotEmpty() ? round($grades->avg('score'), 1) : null,
        ]);
    }

    /** Parent/student submits a sick/permission note that the homeroom teacher sees in the attendance sheet. */
    public function submitExcuse(Request $request)
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'date' => ['required', 'date', 'after_or_equal:'.now()->subDays(7)->toDateString(), 'before_or_equal:today'],
            'status' => ['required', 'in:sick,permission'],
            'notes' => ['nullable', 'string', 'max:280'],
        ]);

        $student = $this->resolveStudent($request, (int) $data['student_id']);
        abort_if(! $student, 404);

        $attendance = Attendance::query()
            ->where('student_id', $student->id)
            ->whereDate('date', $data['date'])
            ->first();

        if (! $attendance) {
            $attendance = new Attendance([
                'student_id' => $student->id,
                'foundation_id' => $student->foundation_id,
                'school_id' => $student->school_id,
                'class_id' => $student->class_id,
                'date' => $data['date'],
            ]);
        }

        $attendance->fill([
            'recorded_by' => $request->user()->id,
            'status' => $data['status'],
            'notes' => $data['notes'] ? trim($data['notes']).' (diajukan via portal)' : 'Diajukan via portal',
        ]);
        $attendance->save();

        return back()->with('success', 'Keterangan kehadiran terkirim ke wali kelas. Terima kasih.');
    }

    public function attendance(Request $request)
    {
        $student = $this->resolveStudent($request, $request->integer('student_id') ?: null);
        abort_if(! $student, 404);

        $attendances = $student->attendances()->latest('date')->paginate(31);

        return view('portal.attendance', [
            'student' => $student,
            'students' => $this->visibleStudents($request),
            'attendances' => $attendances,
        ]);
    }
}
