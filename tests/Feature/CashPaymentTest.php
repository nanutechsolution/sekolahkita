<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Payments\PaymentService;

function makeCashInvoice($ctx): Invoice
{
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09', $ctx['treasurer']);

    return Invoice::where('student_id', $ctx['student']->id)->where('period', '2026-09')->first();
}

test('bayar tunai penuh melunasi, membuat kuitansi, dan tercatat di audit log', function () {
    $ctx = makeSchoolContext();
    $invoice = makeCashInvoice($ctx);

    $payment = app(PaymentService::class)->recordCashPayment($invoice, 250000, $ctx['treasurer']);

    expect($payment->status)->toBe(PaymentStatus::Paid)
        ->and($payment->receipt_number)->toStartWith('KWT-')
        ->and($invoice->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and(AuditLog::where('action', 'payment.cash_recorded')->exists())->toBeTrue();
});

test('bayar tunai sebagian berstatus cicilan dengan sisa benar', function () {
    $ctx = makeSchoolContext();
    $invoice = makeCashInvoice($ctx);

    app(PaymentService::class)->recordCashPayment($invoice, 100000, $ctx['treasurer']);

    $fresh = $invoice->fresh();
    expect($fresh->status)->toBe(InvoiceStatus::Partial)
        ->and($fresh->remainingAmount())->toBe(150000.0);
});

test('bayar tunai melebihi sisa ditolak', function () {
    $ctx = makeSchoolContext();
    $invoice = makeCashInvoice($ctx);

    expect(fn () => app(PaymentService::class)->recordCashPayment($invoice, 999999, $ctx['treasurer']))
        ->toThrow(\InvalidArgumentException::class);
});

test('halaman kasir dapat dicatat bendahara yang 2FA-nya aktif', function () {
    $ctx = makeSchoolContext();
    $this->actingAs(enableTwoFactorFor($ctx['treasurer']))
        ->withSession(['two_factor_verified_user_id' => $ctx['treasurer']->id]);

    $invoice = makeCashInvoice($ctx);
    $this->post(route('staff.kasir.cash', $invoice), ['amount' => 250000])
        ->assertRedirect();

    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);
});
