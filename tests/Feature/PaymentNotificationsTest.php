<?php

use App\Mail\InvoiceReminderMail;
use App\Mail\PaymentReceiptMail;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Billing\InvoiceReminderService;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\Mail;

test('bayar tunai mengirim email kuitansi ke orang tua dan tercatat di WA log', function () {
    Mail::fake();
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();

    app(PaymentService::class)->recordCashPayment($invoice, 250000, $ctx['treasurer']);

    Mail::assertSent(PaymentReceiptMail::class, function ($mail) use ($ctx) {
        return $mail->hasTo($ctx['parent']->email);
    });
    expect(NotificationLog::where('student_id', $ctx['student']->id)
        ->where('message', 'like', '%telah diterima%')->exists())->toBeTrue();
});

test('pengingat tagihan terkirim sekali per hari per tagihan', function () {
    Mail::fake();
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-08'); // jatuh tempo lampau (terlambat)
    $service = app(InvoiceReminderService::class);

    $first = $service->sendDueReminders($ctx['school'], 3);
    $second = $service->sendDueReminders($ctx['school'], 3);

    expect($first)->toBeGreaterThan(0)
        ->and($second)->toBe(0);
    Mail::assertSent(InvoiceReminderMail::class);
});
