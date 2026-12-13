<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\Role;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class OnlinePaymentController extends Controller
{
    public function store(Request $request, Invoice $invoice, PaymentService $payments)
    {
        $user = $request->user();
        $allowed = ($user->role === Role::Parent && $user->guardianStudents()->whereKey($invoice->student_id)->exists())
            || ($user->role === Role::Student && (int) $user->ownStudent?->id === (int) $invoice->student_id);
        abort_unless($allowed, 403);

        $data = $request->validate([
            'method' => ['required', 'in:va,qris'],
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            $payment = $payments->createOnlinePayment($invoice, PaymentMethod::from($data['method']), (float) $data['amount']);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('portal.payment.show', $payment);
    }

    public function show(Payment $payment)
    {
        $user = request()->user();
        $allowed = ($user->role === Role::Parent && $user->guardianStudents()->whereKey($payment->student_id)->exists())
            || ($user->role === Role::Student && (int) $user->ownStudent?->id === (int) $payment->student_id)
            || $user->can('view', $payment);
        abort_unless($allowed, 403);

        return view('portal.payment-show', [
            'payment' => $payment->load(['invoice', 'school']),
            'sandbox' => app()->environment('local', 'testing')
                || config('services.sekolahkita_gateway.provider') === 'sandbox' && ! app()->environment('production'),
        ]);
    }

    public function refreshStatus(Request $request, Payment $payment, PaymentService $payments)
    {
        $user = $request->user();
        $allowed = ($user->role === Role::Parent && $user->guardianStudents()->whereKey($payment->student_id)->exists())
            || ($user->role === Role::Student && (int) $user->ownStudent?->id === (int) $payment->student_id)
            || $user->can('view', $payment);
        abort_unless($allowed, 403);

        try {
            $result = $payments->refreshPaymentStatus($payment);
            $message = 'Status dari gateway: '.$result['result'].'.';
            $flash = $result['result'] === 'paid' ? 'success' : 'warning';
        } catch (\RuntimeException $e) {
            $message = $e->getMessage();
            $flash = 'warning';
        }

        return redirect()->route('portal.payment.show', $payment)->with($flash, $message);
    }

    /** Sandbox-only: simulate a correctly signed gateway webhook (disabled in production). */
    public function simulate(Request $request, Payment $payment, PaymentService $payments)
    {
        abort_if(app()->environment('production'), 404, 'Simulasi pembayaran hanya tersedia di sandbox.');

        $school = $payment->school ?? $payment->foundation?->schools()->first() ?? School::find($payment->school_id);
        abort_if(! $school, 404);

        $payload = [
            'event_id' => 'sim-'.uniqid(),
            'provider_ref' => $payment->provider_ref,
            'amount' => (string) $payment->amount,
            'status' => 'paid',
        ];
        $signature = $payments->gateway()->sign($school, $payload);
        $result = $payments->handleWebhook($school, $payload, $signature);

        return redirect()->route('portal.payment.show', $payment)
            ->with($result['result'] === 'paid' ? 'success' : 'warning', 'Hasil simulasi webhook: '.$result['result']);
    }
}
