<?php

use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\SchoolClass;
use App\Services\AcademicYearRolloverService;
use App\Services\Billing\InvoiceGenerationService;
use Illuminate\Support\Facades\Mail;

test('halaman piutang mengelompokkan tunggakan dan pengingat per tagihan bekerja sekali sehari', function () {
    Mail::fake();
    $ctx = makeSchoolContext();
    // Jatuh tempo 10 Nov 2026 -> pada hari test (Des 2026) lewat 31–60 hari.
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-11');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();
    $treasurer = enableTwoFactorFor($ctx['treasurer']);

    $this->actingAs($treasurer)
        ->withSession(['two_factor_verified_user_id' => $treasurer->id])
        ->get(route('staff.arrears'))
        ->assertOk()
        ->assertSee('Piutang SPP')
        ->assertSee('Lewat 31–60 hari');

    $this->actingAs($treasurer)
        ->withSession(['two_factor_verified_user_id' => $treasurer->id])
        ->post(route('staff.arrears.remind', $invoice))
        ->assertRedirect();

    $this->actingAs($treasurer)
        ->withSession(['two_factor_verified_user_id' => $treasurer->id])
        ->post(route('staff.arrears.remind', $invoice))
        ->assertRedirect();

    expect(NotificationLog::where('related_type', Invoice::class)->where('related_id', $invoice->id)->count())->toBe(1);
});

test('rollover membuat tahun ajaran baru dengan kelas tersalin dan mengaktifkannya', function () {
    $ctx = makeSchoolContext();

    $result = app(AcademicYearRolloverService::class)->rollover(
        $ctx['school'],
        $ctx['year'],
        '2027/2028',
        '2027-07-01',
        '2028-06-30',
        true
    );

    expect($result['classes_created'])->toBe(2)
        ->and($result['year']->is_active)->toBeTrue()
        ->and($ctx['year']->fresh()->is_active)->toBeFalse();

    $cloned = SchoolClass::where('academic_year_id', $result['year']->id)->where('name', 'VII-A')->first();
    expect($cloned)->not->toBeNull()
        ->and($cloned->homeroom_teacher_id)->toBe($ctx['homeroom']->id)
        ->and($cloned->level)->toBe('8');
});

test('rollover dengan nama yang sudah ada ditolak', function () {
    $ctx = makeSchoolContext();

    expect(fn () => app(AcademicYearRolloverService::class)->rollover(
        $ctx['school'], $ctx['year'], '2026/2027', '2027-07-01', '2028-06-30'
    ))->toThrow(InvalidArgumentException::class);
});
