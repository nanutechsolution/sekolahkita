<?php

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\School;
use App\Models\Student;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Payments\PaymentService;
use App\Services\SubscriptionService;

test('batas jumlah sekolah mengikuti paket yayasan', function () {
    $ctx = makeSchoolContext();
    $ctx['plan']->update(['max_schools' => 1]);

    $this->actingAs($ctx['foundationAdmin']);

    expect(fn () => School::create([
        'foundation_id' => $ctx['foundation']->id,
        'name' => 'Sekolah Ke-2',
        'slug' => 'sekolah-ke-2',
        'level' => 'sd',
    ]))->toThrow(\DomainException::class);
});

test('batas jumlah siswa mengikuti paket yayasan', function () {
    $ctx = makeSchoolContext();
    $ctx['plan']->update(['max_students' => 2]); // student + otherStudent sudah 2

    $this->actingAs($ctx['operator']);

    expect(fn () => Student::create([
        'school_id' => $ctx['school']->id,
        'class_id' => $ctx['class']->id,
        'academic_year_id' => $ctx['year']->id,
        'name' => 'Siswa Ketiga',
        'status' => 'active',
    ]))->toThrow(\DomainException::class);
});

test('refund sebagian mengembalikan status tagihan menjadi cicilan dan tercatat audit', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();

    $payment = app(PaymentService::class)->recordCashPayment($invoice, 250000, $ctx['treasurer']);
    expect($invoice->fresh()->status)->toBe(InvoiceStatus::Paid);

    $refund = app(PaymentService::class)->refundPayment($payment, 100000, $ctx['treasurer'], 'Kelebihan bayar');

    $fresh = $invoice->fresh();
    expect($refund->isRefund())->toBeTrue()
        ->and((float) $refund->amount)->toBe(-100000.0)
        ->and($fresh->status)->toBe(InvoiceStatus::Partial)
        ->and($fresh->remainingAmount())->toBe(100000.0)
        ->and(\App\Models\AuditLog::where('action', 'payment.refunded')->exists())->toBeTrue();
});

test('refund melebihi yang sudah dibayar ditolak', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();
    $payment = app(PaymentService::class)->recordCashPayment($invoice, 50000, $ctx['treasurer']);

    expect(fn () => app(PaymentService::class)->refundPayment($payment, 60000, $ctx['treasurer']))
        ->toThrow(\InvalidArgumentException::class);
});

test('tagihan belum dibayar dapat dibatalkan, yang sudah dibayar tidak', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $service = app(InvoiceGenerationService::class);

    $a = Invoice::where('student_id', $ctx['student']->id)->first();
    $service->cancelInvoice($a, $ctx['treasurer'], 'Salah periode');
    expect($a->fresh()->status)->toBe(InvoiceStatus::Cancelled);

    $b = Invoice::where('student_id', $ctx['otherStudent']->id)->first();
    app(PaymentService::class)->recordCashPayment($b, 250000, $ctx['treasurer']);
    expect(fn () => $service->cancelInvoice($b, $ctx['treasurer']))
        ->toThrow(\InvalidArgumentException::class);
});

test('akun nonaktif tidak dapat login', function () {
    $ctx = makeSchoolContext();
    $ctx['parent']->update(['is_active' => false]);

    $this->post(route('login.attempt'), [
        'email' => $ctx['parent']->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
