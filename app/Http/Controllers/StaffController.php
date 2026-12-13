<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\Role;
use App\Exports\ArrearsExport;
use App\Exports\AttendanceRecapExport;
use App\Exports\AuditLogExport;
use App\Exports\DapodikExport;
use App\Exports\GradeExport;
use App\Exports\StudentExport;
use App\Exports\StudentTemplateExport;
use App\Exports\TeacherExport;
use App\Exports\TeacherTemplateExport;
use App\Imports\StudentImport;
use App\Imports\TeacherImport;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ScheduleEntry;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Billing\InvoiceReminderService;
use App\Services\BulkPromotionService;
use App\Services\Payments\PaymentService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class StaffController extends Controller
{
    public function hub(Request $request)
    {
        return view('staff.index');
    }

    public function jadwalku(Request $request)
    {
        $user = $request->user();
        $day = now()->dayOfWeekIso; // 1=Senin .. 7=Minggu
        $teacher = $user->teacherProfile;

        $entries = ScheduleEntry::query()
            ->where('day_of_week', $day)
            ->when($teacher, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->with(['subject', 'schoolClass', 'teacher.user'])
            ->orderBy('start_time')
            ->get();

        return view('staff.jadwal', [
            'entries' => $entries,
            'teacher' => $teacher,
            'dayLabel' => now()->translatedFormat('l, d M Y'),
        ]);
    }

    public function exportDapodik(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Operator, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        return Excel::download(new DapodikExport($request->user()->school), 'dapodik-sekolah.xlsx');
    }

    public function exportAudit(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        return Excel::download(new AuditLogExport($request->user()), 'log-audit.xlsx');
    }

    public function presensi(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $classes = SchoolClass::query()->orderBy('name')->get();
        $selected = $classes->firstWhere('id', (int) $request->query('class_id')) ?? $classes->first();
        $date = $request->query('date', now()->toDateString());

        $recap = collect();
        if ($selected) {
            $start = Carbon::parse($date)->subDays(29)->toDateString();
            $counts = Attendance::query()
                ->where('class_id', $selected->id)
                ->whereDate('date', '>=', $start)
                ->whereDate('date', '<=', $date)
                ->selectRaw('student_id, status, COUNT(*) as total')
                ->groupBy('student_id', 'status')
                ->get()
                ->groupBy('student_id');

            $recap = $selected->students()->where('status', 'active')->orderBy('name')->get()
                ->map(function ($student) use ($counts) {
                    $c = [];
                    foreach ($counts->get($student->id, collect()) as $row) {
                        $key = $row->status instanceof AttendanceStatus ? $row->status->value : (string) $row->status;
                        $c[$key] = (int) $row->total;
                    }

                    return [
                        'student' => $student,
                        'present' => (int) ($c['present'] ?? 0),
                        'sick' => (int) ($c['sick'] ?? 0),
                        'permission' => (int) ($c['permission'] ?? 0),
                        'absent' => (int) ($c['absent'] ?? 0),
                        'late' => (int) ($c['late'] ?? 0),
                    ];
                });
        }

        return view('staff.presensi', [
            'classes' => $classes,
            'selectedClass' => $selected,
            'date' => $date,
            'recap' => $recap,
        ]);
    }

    public function bulkPromotion(Request $request, BulkPromotionService $promotions)
    {
        abort_unless($request->user()->hasRole(Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $data = $request->validate([
            'from_class_id' => ['required', 'integer', 'exists:classes,id'],
            'to_class_id' => ['required', 'integer', 'exists:classes,id', 'different:from_class_id'],
            'min_average' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $from = SchoolClass::findOrFail($data['from_class_id']);
        $to = SchoolClass::findOrFail($data['to_class_id']);
        abort_if((int) $from->school_id !== (int) $to->school_id, 422, 'Kelas asal dan tujuan harus satu sekolah.');
        abort_unless($request->user()->can('update', $from), 403);

        $result = $promotions->promoteClass($from, $to, $data['min_average'] !== null ? (float) $data['min_average'] : null, $request->user());

        return back()->with('promo_result', $result)
            ->with('success', "{$result['promoted']} siswa berhasil naik kelas ke {$to->name}. ".count($result['skipped']).' siswa ditahan (lihat daftar di bawah).');
    }

    public function gradeEntry(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $classes = SchoolClass::query()->orderBy('name')->get();
        $subjects = Subject::query()->orderBy('name')->get();
        $class = SchoolClass::find($request->integer('class_id')) ?? $classes->first();
        $subject = Subject::find($request->integer('subject_id')) ?? $subjects->first();
        $semester = (int) ($request->query('semester', 1));

        $existing = $class && $subject
            ? Grade::query()
                ->where('subject_id', $subject->id)
                ->where('semester', $semester)
                ->whereIn('student_id', $class->students()->pluck('id'))
                ->get()
                ->keyBy('student_id')
            : collect();

        return view('staff.penilaian', [
            'classes' => $classes,
            'subjects' => $subjects,
            'class' => $class,
            'subject' => $subject,
            'semester' => $semester,
            'students' => $class ? $class->students()->where('status', 'active')->orderBy('name')->get() : collect(),
            'existing' => $existing,
        ]);
    }

    public function gradeEntryStore(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'semester' => ['required', 'integer', 'in:1,2'],
            'scores' => ['required', 'array'],
            'scores.*.score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scores.*.knowledge_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'scores.*.skill_score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $class = SchoolClass::findOrFail($data['class_id']);
        $subject = Subject::findOrFail($data['subject_id']);
        $teacher = $request->user()->teacherProfile;

        $saved = 0;
        $errors = [];
        $students = $class->students()->where('status', 'active')->get()->keyBy('id');

        foreach ($data['scores'] as $studentId => $row) {
            $student = $students->get((int) $studentId);
            if (! $student) {
                continue;
            }
            $allEmpty = blank($row['score'] ?? null) && blank($row['knowledge_score'] ?? null) && blank($row['skill_score'] ?? null);
            if ($allEmpty) {
                continue;
            }

            $grade = Grade::query()
                ->where('student_id', $student->id)
                ->where('subject_id', $subject->id)
                ->where('semester', (int) $data['semester'])
                ->where('academic_year_id', $class->academic_year_id)
                ->first() ?? new Grade([
                    'student_id' => $student->id,
                    'subject_id' => $subject->id,
                    'semester' => (int) $data['semester'],
                    'academic_year_id' => $class->academic_year_id,
                    'foundation_id' => $student->foundation_id,
                    'school_id' => $student->school_id,
                ]);

            $grade->fill([
                'score' => $row['score'] ?? null,
                'knowledge_score' => $row['knowledge_score'] ?? null,
                'skill_score' => $row['skill_score'] ?? null,
                'teacher_id' => $teacher?->id,
                'recorded_by' => $request->user()->id,
            ]);

            try {
                $grade->save();
                $saved++;
            } catch (ValidationException $e) {
                $errors[] = $student->name.': '.implode(' ', $e->validator->errors()->all());
            }
        }

        return back()->with('success', "{$saved} nilai tersimpan. ".count($errors).' baris bermasalah dilewati.')
            ->with('grade_errors', $errors);
    }

    public function piutang(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $school = $request->user()->school ?? $request->user()->foundation?->schools()->first();
        $arrears = $school
            ? app(InvoiceGenerationService::class)->arrearsFor($school)
            : collect();

        $buckets = [
            'over60' => ['label' => 'Lewat > 60 hari', 'count' => 0, 'amount' => 0.0],
            '31_60' => ['label' => 'Lewat 31–60 hari', 'count' => 0, 'amount' => 0.0],
            '1_30' => ['label' => 'Lewat 1–30 hari', 'count' => 0, 'amount' => 0.0],
            'future' => ['label' => 'Belum jatuh tempo', 'count' => 0, 'amount' => 0.0],
        ];

        foreach ($arrears as $invoice) {
            $daysOverdue = $invoice->due_date ? (int) $invoice->due_date->diffInDays(now(), false) : 0;
            $key = $daysOverdue > 60 ? 'over60' : ($daysOverdue > 30 ? '31_60' : ($daysOverdue > 0 ? '1_30' : 'future'));
            $buckets[$key]['count']++;
            $buckets[$key]['amount'] += $invoice->remainingAmount();
        }

        return view('staff.piutang', [
            'arrears' => $arrears,
            'buckets' => $buckets,
            'totalRemaining' => (float) $arrears->sum(fn ($i) => $i->remainingAmount()),
        ]);
    }

    public function remindInvoice(Request $request, Invoice $invoice, InvoiceReminderService $reminders)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);
        abort_unless($request->user()->can('view', $invoice), 403);

        $sent = $reminders->remindInvoice($invoice);

        return back()->with($sent ? 'success' : 'warning', $sent
            ? 'Pengingat WA/email terkirim ke orang tua.'
            : 'Pengingat sudah dikirim hari ini untuk tagihan ini.');
    }

    public function suratAktif(Request $request, Student $student)
    {
        abort_unless($request->user()->can('view', $student), 403);

        $purpose = trim((string) $request->query('purpose', 'administrasi kependudukan'));
        $student->load(['schoolClass', 'academicYear', 'school']);
        $principal = User::query()
            ->where('school_id', $student->school_id)
            ->where('role', Role::Principal->value)
            ->first();

        $pdf = Pdf::loadView('pdf.surat-aktif', [
            'student' => $student,
            'school' => $student->school,
            'purpose' => $purpose,
            'principalName' => $principal?->name ?? 'Kepala Sekolah',
            'letterNumber' => 'SKET-AKTIF/'.$student->school_id.'/'.$student->id.'/'.now()->format('Ymd'),
        ])->setPaper('a4');

        return $pdf->download('surat-keterangan-aktif-'.$student->id.'.pdf');
    }

    public function kasir(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $q = trim((string) $request->query('q', ''));
        $invoices = Invoice::query()
            ->whereRaw('amount - discount_amount > amount_paid')
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->with(['student.schoolClass'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('number', 'like', "%{$q}%")
                        ->orWhereHas('student', fn ($s) => $s->where('name', 'like', "%{$q}%")->orWhere('nisn', 'like', "%{$q}%"));
                });
            })
            ->orderBy('due_date')
            ->limit(30)
            ->get();

        $cashToday = Payment::query()
            ->where('method', 'cash')
            ->where('status', 'paid')
            ->whereNull('refund_of_id')
            ->whereDate('paid_at', now()->toDateString())
            ->when($request->user()->school_id, fn ($qq) => $qq->where('school_id', $request->user()->school_id))
            ->when($request->user()->foundation_id && ! $request->user()->school_id, fn ($qq) => $qq->where('foundation_id', $request->user()->foundation_id))
            ->sum('amount');
        $refundToday = abs((float) Payment::query()
            ->whereNotNull('refund_of_id')
            ->whereDate('paid_at', now()->toDateString())
            ->when($request->user()->school_id, fn ($qq) => $qq->where('school_id', $request->user()->school_id))
            ->sum('amount'));

        return view('staff.kasir', [
            'invoices' => $invoices,
            'q' => $q,
            'cashToday' => (float) $cashToday,
            'refundToday' => $refundToday,
            'cashNetToday' => (float) $cashToday - $refundToday,
        ]);
    }

    public function payCash(Request $request, Invoice $invoice, PaymentService $payments)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);
        abort_unless($request->user()->can('update', $invoice), 403);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $payment = $payments->recordCashPayment($invoice, (float) $data['amount'], $request->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        return redirect()->route('staff.receipt', $payment)->with('success', 'Pembayaran tunai tercatat. Kuitansi '.$payment->receipt_number.' siap dicetak.');
    }

    public function refund(Request $request, Payment $payment, PaymentService $payments)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $payments->refundPayment($payment, (float) $data['amount'], $request->user(), $data['reason'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()])->withInput();
        }

        return redirect()->route('staff.receipt', $payment)->with('success', 'Refund tercatat. Sisa tagihan telah disesuaikan.');
    }

    public function receipt($paymentId)
    {
        $payment = Payment::findOrFail($paymentId);
        abort_unless(request()->user()?->can('view', $payment)
            || $payment->student_id && request()->user()?->guardianStudents()->whereKey($payment->student_id)->exists()
            || $payment->student_id && (int) request()->user()?->ownStudent?->id === (int) $payment->student_id, 403);

        return view('staff.receipt', ['payment' => $payment->load(['invoice', 'student', 'school'])]);
    }

    public function imporForm(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Operator, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $user = $request->user();
        $years = AcademicYear::query()
            ->when($user->school_id, fn ($q) => $q->where('school_id', $user->school_id))
            ->when($user->foundation_id && ! $user->school_id, fn ($q) => $q->where('foundation_id', $user->foundation_id))
            ->orderByDesc('starts_at')->get();

        return view('staff.impor', ['years' => $years]);
    }

    public function impor(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Operator, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'academic_year_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $school = $user->school ?? $user->foundation?->schools()->first();
        abort_if(! $school, 422, 'Sekolah tujuan tidak ditemukan untuk akun ini.');

        $import = new StudentImport($school, $data['academic_year_id'] ?? null, $user->id);
        TenantContext::run($school->foundation_id, $school->id, function () use ($request, $import) {
            Excel::import($import, $request->file('file'));
        });

        return back()->with('import_result', [
            'imported' => $import->imported,
            'errors' => $import->errors,
        ]);
    }

    public function importTeachers(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Operator, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $user = $request->user();
        $school = $user->school ?? $user->foundation?->schools()->first();
        abort_if(! $school, 422, 'Sekolah tujuan tidak ditemukan untuk akun ini.');

        $import = new TeacherImport($school);
        TenantContext::run($school->foundation_id, $school->id, function () use ($request, $import) {
            Excel::import($import, $request->file('file'));
        });

        return back()->with('import_result', [
            'imported' => $import->imported,
            'errors' => $import->errors,
        ]);
    }

    public function teacherTemplate()
    {
        return Excel::download(new TeacherTemplateExport, 'template-guru-sekolahkita.xlsx');
    }

    public function template()
    {
        return Excel::download(new StudentTemplateExport, 'template-siswa-sekolahkita.xlsx');
    }

    public function exportCenter(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Operator, Role::Principal, Role::FoundationAdmin, Role::SuperAdmin, Role::Treasurer), 403);

        return view('staff.ekspor', [
            'classes' => SchoolClass::query()->orderBy('name')->get(),
        ]);
    }

    public function exportGrades(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'semester' => ['required', 'integer', 'in:1,2'],
        ]);

        $class = $data['class_id'] ? SchoolClass::findOrFail($data['class_id']) : null;
        abort_if($class && $request->user()->school_id && (int) $class->school_id !== (int) $request->user()->school_id, 403);

        return Excel::download(new GradeExport($class, (int) $data['semester']), 'nilai-semester-'.$data['semester'].'.xlsx');
    }

    public function exportAttendance(Request $request)
    {
        $data = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $class = SchoolClass::findOrFail($data['class_id']);
        abort_if($request->user()->school_id && (int) $class->school_id !== (int) $request->user()->school_id, 403);

        return Excel::download(
            new AttendanceRecapExport($class, $data['start_date'], $data['end_date']),
            'rekap-presensi.xlsx'
        );
    }

    public function exportArrears(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);
        $school = $request->user()->school;

        return Excel::download(new ArrearsExport($school), 'tunggakan-spp.xlsx');
    }

    public function exportTeachers(Request $request)
    {
        $school = $request->user()->school;

        return Excel::download(new TeacherExport($school), 'data-guru.xlsx');
    }

    public function exportSiswa(Request $request)
    {
        $user = $request->user();
        $school = $user->school_id ? $user->school : null;

        return Excel::download(new StudentExport($school), 'data-siswa.xlsx');
    }

    public function generateInvoices(Request $request, InvoiceGenerationService $service)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-\d{2}$/']]);
        $school = $request->user()->school ?? $request->user()->foundation?->schools()->first();
        abort_if(! $school, 422, 'Sekolah tidak ditemukan.');

        $stats = $service->generateForPeriod($school, $data['period'], $request->user());

        return back()->with('success', "Tagihan {$data['period']}: dibuat {$stats['created']}, sudah ada {$stats['skipped_existing']}, tanpa tarif SPP {$stats['skipped_no_fee']}.");
    }
}
