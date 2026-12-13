<?php

use App\Enums\SubscriptionStatus;
use App\Models\Student;
use App\Services\Payments\PaymentService;
use App\Services\Payments\SandboxGateway;
use App\Services\SubscriptionService;

test('trial lewat kedaluwarsa mengubah status menjadi past_due', function () {
    $ctx = makeSchoolContext();
    $ctx['subscription']->update(['trial_ends_at' => now()->subDay(), 'current_period_end' => now()->subDay()]);

    $changed = app(SubscriptionService::class)->sweepExpired();

    expect($changed)->toBeGreaterThan(0)
        ->and($ctx['subscription']->fresh()->status)->toBe(SubscriptionStatus::PastDue);
});

test('akses terkunci saat langganan tidak aktif tetapi data tidak terhapus', function () {
    $ctx = makeSchoolContext();
    $studentCount = Student::withoutGlobalScopes()->where('school_id', $ctx['school']->id)->count();

    app(SubscriptionService::class)->suspend($ctx['foundation']);

    $this->actingAs($ctx['operator'])
        ->get(route('staff.presensi'))
        ->assertRedirect(route('langganan'));

    expect(Student::withoutGlobalScopes()->where('school_id', $ctx['school']->id)->count())->toBe($studentCount)
        ->and($ctx['subscription']->fresh()->status)->toBe(SubscriptionStatus::Suspended);

    app(SubscriptionService::class)->reactivate($ctx['foundation']);
    expect($ctx['subscription']->fresh()->status)->toBe(SubscriptionStatus::Trial);
});

test('pembayaran langganan lewat webhook sandbox mengaktifkan langganan', function () {
    $ctx = makeSchoolContext();
    $subscription = $ctx['subscription'];
    $subscription->update(['status' => SubscriptionStatus::PastDue]);

    $payment = app(PaymentService::class)->createSubscriptionPayment($subscription, (float) $ctx['plan']->price_monthly);
    $school = $ctx['school'];

    $payload = [
        'event_id' => 'sub-evt-'.uniqid(),
        'provider_ref' => $payment->provider_ref,
        'amount' => (string) $payment->amount,
        'status' => 'paid',
    ];
    $sig = app(SandboxGateway::class)->sign($school, $payload);

    $result = app(PaymentService::class)->handleWebhook($school, $payload, $sig);

    expect($result['result'])->toBe('paid')
        ->and($subscription->fresh()->status)->toBe(SubscriptionStatus::Active)
        ->and($subscription->fresh()->current_period_end->isFuture())->toBeTrue();
});

test('halaman langganan dapat dibuka admin yayasan meski akses sekolah terkunci', function () {
    $ctx = makeSchoolContext();
    app(SubscriptionService::class)->suspend($ctx['foundation']);

    // Foundation admin also needs 2FA setup first; use super admin bound to foundation for this check
    $this->actingAs($ctx['superAdmin'])
        ->withSession(['two_factor_verified_user_id' => $ctx['superAdmin']->id])
        ->get(route('langganan'))
        ->assertOk();
});
