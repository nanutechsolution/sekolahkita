<?php

use App\Models\Announcement;
use App\Models\Grade;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Payments\PaymentService;

test('ketuntasan mengikuti KKTP mapel bila diatur dan default sekolah bila kosong', function () {
    $ctx = makeSchoolContext();
    $ctx['subject']->update(['passing_score' => 80]);

    $grade = Grade::factory()->make([
        'foundation_id' => $ctx['foundation']->id, 'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id, 'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id, 'semester' => 1, 'score' => 75,
    ]);
    $grade->setRelation('subject', $ctx['subject']->fresh());
    $grade->setRelation('school', $ctx['school']->fresh());

    expect($grade->isComplete())->toBeFalse()
        ->and($grade->completionLabel())->toBe('Belum Tuntas');

    $grade->score = 85;
    expect($grade->isComplete())->toBeTrue();

    $ctx['subject']->update(['passing_score' => null]);
    $grade->setRelation('subject', $ctx['subject']->fresh());
    $grade->score = 72;
    expect($grade->isComplete())->toBeTrue(); // default sekolah 70
});

test('pengumuman yang terbit sekarang disiarkan via WA ke orang tua', function () {
    $ctx = makeSchoolContext();

    Announcement::create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'title' => 'Rapat Wali Murid',
        'body' => 'Sabtu pukul 09.00 di aula.',
        'audience' => 'parent',
        'published_at' => now(),
        'created_by' => $ctx['principal']->id,
    ]);

    expect(NotificationLog::where('related_type', Announcement::class)->where('message', 'like', '%Rapat Wali Murid%')->exists())->toBeTrue();
});

test('halaman kasir menampilkan setoran tunai bersih hari ini setelah refund', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-12');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();
    $payment = app(PaymentService::class)->recordCashPayment($invoice, 200000, $ctx['treasurer']);
    app(PaymentService::class)->refundPayment($payment, 50000, $ctx['treasurer'], 'tes');

    $treasurer = enableTwoFactorFor($ctx['treasurer']);
    $this->actingAs($treasurer)
        ->withSession(['two_factor_verified_user_id' => $treasurer->id])
        ->get(route('staff.kasir'))
        ->assertOk()
        ->assertSee('Setoran bersih hari ini: Rp150.000');
});

test('halaman langganan menampilkan pemakaian kuota paket', function () {
    $ctx = makeSchoolContext();
    $admin = enableTwoFactorFor($ctx['foundationAdmin']);

    $this->actingAs($admin)
        ->withSession(['two_factor_verified_user_id' => $admin->id])
        ->get(route('langganan'))
        ->assertOk()
        ->assertSee('Pemakaian Paket')
        ->assertSee('1 / 3')
        ->assertSee('2 / 1,000');
});
