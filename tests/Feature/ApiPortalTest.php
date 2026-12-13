<?php

use App\Services\Billing\InvoiceGenerationService;
use Laravel\Sanctum\Sanctum;

test('login API menerbitkan token dan profil dapat diambil', function () {
    $ctx = makeSchoolContext();

    $response = $this->postJson('/api/v1/login', [
        'email' => $ctx['parent']->email,
        'password' => 'password',
    ])->assertOk()->assertJsonPath('user.role', 'parent');

    $token = $response->json('token');
    expect($token)->not->toBeEmpty();

    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.email', $ctx['parent']->email);
});

test('login API dengan kata sandi salah ditolak 401', function () {
    $ctx = makeSchoolContext();

    $this->postJson('/api/v1/login', [
        'email' => $ctx['parent']->email,
        'password' => 'salah',
    ])->assertUnauthorized();
});

test('orang tua hanya melihat anaknya lewat API dan tidak bisa membayar tagihan anak lain', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $otherInvoice = \App\Models\Invoice::where('student_id', $ctx['otherStudent']->id)->first();

    Sanctum::actingAs($ctx['parent'], ['portal:read', 'payment:create']);

    $this->getJson('/api/v1/students')
        ->assertOk()
        ->assertJsonCount(1, 'students')
        ->assertJsonPath('students.0.id', $ctx['student']->id);

    $this->getJson('/api/v1/students/'.$ctx['otherStudent']->id.'/invoices')->assertNotFound();

    $this->postJson('/api/v1/invoices/'.$otherInvoice->id.'/pay', [
        'method' => 'va',
        'amount' => $otherInvoice->remainingAmount(),
    ])->assertNotFound();
});

test('orang tua dapat membuat pembayaran VA lewat API untuk anaknya', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = \App\Models\Invoice::where('student_id', $ctx['student']->id)->first();

    Sanctum::actingAs($ctx['parent'], ['portal:read', 'payment:create']);

    $this->postJson('/api/v1/invoices/'.$invoice->id.'/pay', [
        'method' => 'qris',
        'amount' => $invoice->remainingAmount(),
    ])->assertCreated()->assertJsonPath('payment.qr_payload', fn ($v) => str_contains($v, 'sandbox'));
});
