<?php

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Payments\HttpGateway;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\Http;

function makeHttpSchoolContext(): array
{
    $ctx = makeSchoolContext();
    $ctx['school']->update([
        'gateway_driver' => 'http',
        'gateway_config' => [
            'endpoint' => 'https://gateway-sekolah.test/charge',
            'token' => 'token-rahasia',
            'secret' => 'rahasia-http',
            'provider' => 'gateway-sekolah',
        ],
    ]);

    return $ctx;
}

test('driver http membuat VA lewat endpoint gateway sekolah dan webhook-nya melunasi', function () {
    Http::fake([
        'gateway-sekolah.test/*' => Http::response(['va_number' => 'VAHTTP123456'], 200),
    ]);
    $ctx = makeHttpSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();

    $payment = app(PaymentService::class)->createOnlinePayment($invoice, \App\Enums\PaymentMethod::VirtualAccount, $invoice->remainingAmount());

    expect($payment->provider)->toBe('gateway-sekolah')
        ->and($payment->va_number)->toBe('VAHTTP123456');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'gateway-sekolah.test/charge')
        && $request->header('Authorization')[0] === 'Bearer token-rahasia');

    $school = $ctx['school']->fresh();
    $payload = [
        'event_id' => 'http-evt-1',
        'provider_ref' => $payment->provider_ref,
        'amount' => (string) $payment->amount,
        'status' => 'paid',
    ];
    $sig = app(HttpGateway::class)->sign($school, $payload);

    $result = app(PaymentService::class)->handleWebhook($school, $payload, $sig);
    expect($result['result'])->toBe('paid')
        ->and($invoice->fresh()->status->value)->toBe('paid');
});

test('driver http tanpa endpoint konfigurasi ditolak dengan pesan jelas', function () {
    $ctx = makeSchoolContext();
    $ctx['school']->update(['gateway_driver' => 'http', 'gateway_config' => ['secret' => 'x']]);
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();

    expect(fn () => app(PaymentService::class)->createOnlinePayment($invoice, \App\Enums\PaymentMethod::VirtualAccount, 1000))
        ->toThrow(\RuntimeException::class);
});

test('kejadian login, gagal login, dan logout tercatat di audit log', function () {
    $ctx = makeSchoolContext();

    $this->post(route('login.attempt'), ['email' => $ctx['parent']->email, 'password' => 'salah'])
        ->assertSessionHasErrors('email');
    expect(AuditLog::where('action', 'auth.failed')->exists())->toBeTrue();

    $this->post(route('login.attempt'), ['email' => $ctx['parent']->email, 'password' => 'password'])
        ->assertRedirect(route('portal'));
    expect(AuditLog::where('action', 'auth.login')->where('user_id', $ctx['parent']->id)->exists())->toBeTrue();

    $this->post(route('logout'))->assertRedirect(route('home'));
    expect(AuditLog::where('action', 'auth.logout')->where('user_id', $ctx['parent']->id)->exists())->toBeTrue();
});

test('rapor massal satu kelas dapat diunduh kepala sekolah sebagai PDF gabungan', function () {
    $ctx = makeSchoolContext();
    \App\Models\Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id, 'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id, 'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id, 'semester' => 1, 'score' => 88,
    ]);

    $principal = enableTwoFactorFor($ctx['principal']);
    $response = $this->actingAs($principal)
        ->withSession(['two_factor_verified_user_id' => $principal->id])
        ->get(route('staff.rapor.class', [$ctx['class'], 1]));

    $response->assertOk();
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});
