<?php

use App\Enums\PaymentMethod;
use App\Models\Grade;
use App\Models\Invoice;
use App\Services\Billing\InvoiceGenerationService;
use App\Services\Payments\PaymentService;
use Illuminate\Support\Facades\Http;

test('orang tua dapat mengunduh kartu siswa PDF dan transkrip semua tahun', function () {
    $ctx = makeSchoolContext();
    Grade::factory()->create([
        'foundation_id' => $ctx['foundation']->id, 'school_id' => $ctx['school']->id,
        'student_id' => $ctx['student']->id, 'subject_id' => $ctx['subject']->id,
        'academic_year_id' => $ctx['year']->id, 'semester' => 1, 'score' => 90,
    ]);

    $card = $this->actingAs($ctx['parent'])->get(route('portal.card', $ctx['student']));
    $card->assertOk();
    expect(substr($card->getContent(), 0, 4))->toBe('%PDF');

    $transcript = $this->actingAs($ctx['parent'])->get(route('portal.transcript', $ctx['student']));
    $transcript->assertOk();
    expect(substr($transcript->getContent(), 0, 4))->toBe('%PDF');

    $this->actingAs($ctx['parent'])->get(route('portal.card', $ctx['otherStudent']))->assertForbidden();
});

test('kartu kelas dapat diunduh staf sekolah', function () {
    $ctx = makeSchoolContext();

    $response = $this->actingAs($ctx['operator'])->get(route('staff.cards.class', $ctx['class']));
    $response->assertOk();
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

test('periksa status ke gateway http melunasi tagihan yang webhook-nya terlewat', function () {
    Http::fake([
        'gateway-sekolah.test/charge' => Http::response(['va_number' => 'VA123'], 200),
        'gateway-sekolah.test/charge/status*' => Http::response(['status' => 'paid'], 200),
    ]);

    $ctx = makeSchoolContext();
    $ctx['school']->update([
        'gateway_driver' => 'http',
        'gateway_config' => [
            'endpoint' => 'https://gateway-sekolah.test/charge',
            'token' => 'token',
            'secret' => 'rahasia-http',
            'provider' => 'gateway-sekolah',
        ],
    ]);
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = Invoice::where('student_id', $ctx['student']->id)->first();
    $payment = app(PaymentService::class)->createOnlinePayment($invoice, PaymentMethod::VirtualAccount, $invoice->remainingAmount());

    $result = app(PaymentService::class)->refreshPaymentStatus($payment);

    expect($result['result'])->toBe('paid')
        ->and($invoice->fresh()->status->value)->toBe('paid');
});
