<?php

use App\Enums\InvoiceStatus;
use App\Enums\StudentStatus;
use App\Models\Invoice;
use App\Services\Billing\InvoiceGenerationService;

test('tagihan bulanan dibuat untuk siswa aktif saja dan idempoten', function () {
    $ctx = makeSchoolContext();
    // Siswa mutasi keluar tidak ditagih
    $ctx['otherStudent']->update(['status' => StudentStatus::TransferredOut]);

    $service = app(InvoiceGenerationService::class);
    $stats = $service->generateForPeriod($ctx['school'], '2026-09');

    expect($stats)->toMatchArray(['created' => 1, 'skipped_existing' => 0, 'skipped_no_fee' => 0]);

    $invoice = Invoice::where('student_id', $ctx['student']->id)->where('period', '2026-09')->first();
    expect($invoice)->not->toBeNull()
        ->and((float) $invoice->amount)->toBe(250000.0)
        ->and($invoice->due_date->day)->toBe(10);

    // Jalan kedua: tidak dobel
    $stats2 = $service->generateForPeriod($ctx['school'], '2026-09');
    expect($stats2['created'])->toBe(0)
        ->and($stats2['skipped_existing'])->toBe(1)
        ->and(Invoice::where('student_id', $ctx['student']->id)->where('period', '2026-09')->count())->toBe(1);
});

test('beasiswa persen dan potongan nominal diterapkan dan dibatasi harga tagihan', function () {
    $ctx = makeSchoolContext();
    $ctx['student']->update([
        'tuition_discount_percent' => 20,
        'tuition_discount_amount' => 10000,
    ]);
    $ctx['otherStudent']->update([
        'tuition_discount_percent' => 80,
        'tuition_discount_amount' => 999999, // melebihi harga -> dibatasi
    ]);

    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-10');

    $a = Invoice::where('student_id', $ctx['student']->id)->where('period', '2026-10')->first();
    $b = Invoice::where('student_id', $ctx['otherStudent']->id)->where('period', '2026-10')->first();

    expect((float) $a->discount_amount)->toBe(60000.0) // 20% dari 250rb + 10rb
        ->and($a->netAmount())->toBe(190000.0)
        ->and((float) $b->discount_amount)->toBe(250000.0)
        ->and($b->netAmount())->toBe(0.0);
});

test('siswa tanpa tarif SPP dilewati dengan hitungan jelas', function () {
    $ctx = makeSchoolContext();
    $ctx['tuition']->update(['is_active' => false]);

    $stats = app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-11');
    expect($stats['created'])->toBe(0)
        ->and($stats)->toMatchArray(['skipped_no_fee' => 2]);
});

test('format periode salah ditolak', function () {
    $ctx = makeSchoolContext();
    expect(fn () => app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], 'September'))
        ->toThrow(\InvalidArgumentException::class);
});

test('tagihan lewat jatuh tempo menjadi tunggakan', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-08'); // jatuh tempo 10 Agu 2026 (lampau)

    $count = app(InvoiceGenerationService::class)->markOverdue($ctx['school']);
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();

    expect($count)->toBeGreaterThan(0)
        ->and($invoice->status)->toBe(InvoiceStatus::Overdue);
});
