<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\WebhookEvent;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\SandboxGateway;

function signedPayload($school, Payment $payment, array $override = []): array
{
    $payload = array_merge([
        'event_id' => 'evt-'.uniqid(),
        'provider_ref' => $payment->provider_ref,
        'amount' => (string) $payment->amount,
        'status' => 'paid',
    ], $override);

    return [$payload, app(SandboxGateway::class)->sign($school, $payload)];
}

function makeInvoiceWithPayment($ctx, string $period = '2026-09'): array
{
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], $period);
    $invoice = Invoice::where('student_id', $ctx['student']->id)->where('period', $period)->first();
    $payment = app(PaymentService::class)->createOnlinePayment($invoice, PaymentMethod::VirtualAccount, $invoice->remainingAmount());

    return [$invoice, $payment];
}

test('webhook valid melunasi tagihan dan membuat kuitansi', function () {
    $ctx = makeSchoolContext();
    [$invoice, $payment] = makeInvoiceWithPayment($ctx);
    expect($payment->va_number)->not->toBeNull();

    [$payload, $sig] = signedPayload($ctx['school'], $payment);
    $result = app(PaymentService::class)->handleWebhook($ctx['school'], $payload, $sig);

    expect($result['result'])->toBe('paid')
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($payment->fresh()->receipt_number)->not->toBeNull();
});

test('webhook dobel diproses sekali saja (idempoten)', function () {
    $ctx = makeSchoolContext();
    [$invoice, $payment] = makeInvoiceWithPayment($ctx);

    [$payload, $sig] = signedPayload($ctx['school'], $payment);
    $first = app(PaymentService::class)->handleWebhook($ctx['school'], $payload, $sig);
    $second = app(PaymentService::class)->handleWebhook($ctx['school'], $payload, $sig);

    expect($first['result'])->toBe('paid')
        ->and($second['result'])->toBe('duplicate')
        ->and((float) $invoice->fresh()->amount_paid)->toBe(250000.0)
        ->and(WebhookEvent::where('event_id', $payload['event_id'])->count())->toBe(1);
});

test('webhook dengan signature palsu ditolak', function () {
    $ctx = makeSchoolContext();
    [$invoice, $payment] = makeInvoiceWithPayment($ctx);

    [$payload] = signedPayload($ctx['school'], $payment);
    $result = app(PaymentService::class)->handleWebhook($ctx['school'], $payload, 'signature-palsu');

    expect($result['result'])->toBe('invalid_signature')
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Pending)
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid);

    // Lewat HTTP endpoint juga 403 (event baru, bukan duplikat event di atas)
    [$payload2] = signedPayload($ctx['school'], $payment);
    $this->postJson('/webhooks/'.$ctx['school']->slug, $payload2, ['X-Signature' => 'palsu'])
        ->assertForbidden();
});

test('webhook nominal beda ditolak dan tagihan tidak lunas', function () {
    $ctx = makeSchoolContext();
    [$invoice, $payment] = makeInvoiceWithPayment($ctx);

    [$payload, $sig] = signedPayload($ctx['school'], $payment, ['amount' => '1000']);
    $result = app(PaymentService::class)->handleWebhook($ctx['school'], $payload, $sig);

    expect($result['result'])->toBe('amount_mismatch')
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Unpaid);
});

test('webhook telat setelah masa berlaku tetap diterima bila nominal cocok', function () {
    $ctx = makeSchoolContext();
    [$invoice, $payment] = makeInvoiceWithPayment($ctx);
    $payment->update(['expires_at' => now()->subHour(), 'status' => PaymentStatus::Expired]);

    [$payload, $sig] = signedPayload($ctx['school'], $payment);
    $result = app(PaymentService::class)->handleWebhook($ctx['school'], $payload, $sig);

    expect($result['result'])->toBe('paid')
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);
});

test('endpoint HTTP webhook valid mengembalikan 200 dan melunasi', function () {
    $ctx = makeSchoolContext();
    [$invoice, $payment] = makeInvoiceWithPayment($ctx);

    [$payload, $sig] = signedPayload($ctx['school'], $payment);
    $this->postJson('/webhooks/'.$ctx['school']->slug, $payload, ['X-Signature' => $sig])
        ->assertOk()
        ->assertJsonPath('payment_id', $payment->id);

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);
});
