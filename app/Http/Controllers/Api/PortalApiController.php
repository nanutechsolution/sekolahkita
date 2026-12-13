<?php

namespace App\Http\Controllers\Api;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Student;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalApiController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            return response()->json(['message' => 'Email atau kata sandi tidak cocok.'], 401);
        }

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();

            return response()->json(['message' => 'Akun tidak aktif.'], 403);
        }
        Auth::logout();

        $abilities = $user->role->isStaff()
            ? ['staff:read', 'portal:read']
            : ['portal:read', 'payment:create'];

        $token = $user->createToken('sekolahkita-api', $abilities)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userArray($user),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token dicabut.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $this->userArray($request->user())]);
    }

    public function students(Request $request)
    {
        $students = $this->visibleStudents($request)
            ->map(fn (Student $s) => $this->studentArray($s));

        return response()->json(['students' => $students]);
    }

    public function studentInvoices(Request $request, Student $student)
    {
        $student = $this->resolveVisibleStudent($request, $student);

        return response()->json([
            'student' => $this->studentArray($student),
            'invoices' => $student->invoices()->orderByDesc('period')->get()->map(fn (Invoice $i) => $this->invoiceArray($i)),
        ]);
    }

    public function studentGrades(Request $request, Student $student)
    {
        $student = $this->resolveVisibleStudent($request, $student);
        $semester = $request->integer('semester', 1);

        return response()->json([
            'student' => $this->studentArray($student),
            'semester' => $semester,
            'grades' => $student->grades()->with('subject')->where('semester', $semester)->get()
                ->map(fn ($g) => [
                    'subject' => $g->subject?->name,
                    'score' => (float) $g->score,
                    'knowledge_score' => $g->knowledge_score !== null ? (float) $g->knowledge_score : null,
                    'skill_score' => $g->skill_score !== null ? (float) $g->skill_score : null,
                    'predicate' => $g->predicate(),
                ]),
        ]);
    }

    public function studentAttendance(Request $request, Student $student)
    {
        $student = $this->resolveVisibleStudent($request, $student);

        return response()->json([
            'student' => $this->studentArray($student),
            'attendance' => $student->attendances()->latest('date')->limit(31)->get()
                ->map(fn ($a) => ['date' => $a->date->toDateString(), 'status' => $a->status->value, 'label' => $a->status->label()]),
        ]);
    }

    public function payInvoice(Request $request, Invoice $invoice, PaymentService $payments)
    {
        $user = $request->user();
        abort_unless($user->can('view', $invoice), 404);

        $data = $request->validate([
            'method' => ['required', 'in:va,qris'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $payment = $payments->createOnlinePayment($invoice, PaymentMethod::from($data['method']), (float) $data['amount']);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'payment' => [
                'id' => $payment->id,
                'provider_ref' => $payment->provider_ref,
                'va_number' => $payment->va_number,
                'qr_payload' => $payment->qr_payload,
                'amount' => (float) $payment->amount,
                'status' => $payment->status->value,
                'expires_at' => $payment->expires_at?->toISOString(),
                'webhook_url' => $payment->school_id
                    ? url('/webhooks/'.$payment->school->slug)
                    : null,
            ],
        ], 201);
    }

    protected function visibleStudents(Request $request)
    {
        $user = $request->user();
        if ($user->role === Role::Student) {
            return Student::whereKey($user->ownStudent?->id)->with(['schoolClass', 'school'])->get();
        }
        if ($user->role === Role::Parent) {
            return $user->guardianStudents()->with(['schoolClass', 'school'])->get();
        }

        return Student::query()->with(['schoolClass', 'school'])->orderBy('name')->get();
    }

    protected function resolveVisibleStudent(Request $request, Student $student): Student
    {
        // Route-model binding already applies tenant scope; parents/students
        // get an extra relationship check (404 rather than leaking existence).
        $visible = $this->visibleStudents($request)->contains('id', $student->id);
        abort_unless($visible, 404);

        return $student;
    }

    protected function userArray($user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'role_label' => $user->role->label(),
        ];
    }

    protected function studentArray(Student $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'nisn' => $s->nisn,
            'class' => $s->schoolClass?->name,
            'school' => $s->school?->name,
            'status' => $s->status->value,
        ];
    }

    protected function invoiceArray(Invoice $i): array
    {
        return [
            'id' => $i->id,
            'number' => $i->number,
            'title' => $i->title,
            'period' => $i->period,
            'status' => $i->status->value,
            'amount' => (float) $i->amount,
            'discount_amount' => (float) $i->discount_amount,
            'amount_paid' => (float) $i->amount_paid,
            'remaining' => $i->remainingAmount(),
            'due_date' => $i->due_date?->toDateString(),
        ];
    }
}
