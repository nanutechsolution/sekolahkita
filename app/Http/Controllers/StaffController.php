<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Exports\StudentExport;
use App\Exports\StudentTemplateExport;
use App\Imports\StudentImport;
use App\Models\AcademicYear;
use App\Models\Invoice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class StaffController extends Controller
{
    public function presensi(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Teacher, Role::HomeroomTeacher, Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);

        $classes = SchoolClass::query()->orderBy('name')->get();
        $selected = $classes->firstWhere('id', (int) $request->query('class_id')) ?? $classes->first();

        return view('staff.presensi', [
            'classes' => $classes,
            'selectedClass' => $selected,
            'date' => $request->query('date', now()->toDateString()),
        ]);
    }

    public function bulkPromotion(Request $request, \App\Services\BulkPromotionService $promotions)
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

        return view('staff.kasir', ['invoices' => $invoices, 'q' => $q]);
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

    public function refund(Request $request, \App\Models\Payment $payment, PaymentService $payments)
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
        $payment = \App\Models\Payment::findOrFail($paymentId);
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
        \App\Support\TenantContext::run($school->foundation_id, $school->id, function () use ($request, $import) {
            Excel::import($import, $request->file('file'));
        });

        return back()->with('import_result', [
            'imported' => $import->imported,
            'errors' => $import->errors,
        ]);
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

        return Excel::download(new \App\Exports\GradeExport($class, (int) $data['semester']), 'nilai-semester-'.$data['semester'].'.xlsx');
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
            new \App\Exports\AttendanceRecapExport($class, $data['start_date'], $data['end_date']),
            'rekap-presensi.xlsx'
        );
    }

    public function exportArrears(Request $request)
    {
        abort_unless($request->user()->hasRole(Role::Treasurer, Role::Principal, Role::Operator, Role::FoundationAdmin, Role::SuperAdmin), 403);
        $school = $request->user()->school;

        return Excel::download(new \App\Exports\ArrearsExport($school), 'tunggakan-spp.xlsx');
    }

    public function exportTeachers(Request $request)
    {
        $school = $request->user()->school;

        return Excel::download(new \App\Exports\TeacherExport($school), 'data-guru.xlsx');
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
