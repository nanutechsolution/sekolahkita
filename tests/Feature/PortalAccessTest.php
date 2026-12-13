<?php

use App\Services\Billing\InvoiceGenerationService;

test('landing dan halaman masuk dapat dibuka tamu', function () {
    $this->get('/')->assertOk()->assertSee('Urusan sekolah beres');
    $this->get(route('login'))->assertOk()->assertSee('Masuk SekolahKita');
});

test('orang tua melihat dashboard anaknya sendiri', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');

    $this->actingAs($ctx['parent'])
        ->get(route('portal'))
        ->assertOk()
        ->assertSee($ctx['student']->name)
        ->assertSee('Tagihan');
});

test('orang tua tidak bisa membuka data anak lain lewat parameter', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['parent'])
        ->get(route('portal.invoices', ['student_id' => $ctx['otherStudent']->id]))
        ->assertNotFound();

    $this->actingAs($ctx['parent'])
        ->get(route('portal.grades', ['student_id' => $ctx['otherStudent']->id]))
        ->assertNotFound();
});

test('siswa hanya melihat dirinya sendiri', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['studentUser'])
        ->get(route('portal'))
        ->assertOk()
        ->assertSee($ctx['student']->name);
});

test('orang tua dan siswa tidak dapat masuk panel staf', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['parent'])->get('/admin')->assertForbidden();
    $this->actingAs($ctx['studentUser'])->get('/admin')->assertForbidden();
});

test('checkout online orang tua membuat VA lalu simulasi sandbox melunasi tagihan', function () {
    $ctx = makeSchoolContext();
    app(InvoiceGenerationService::class)->generateForPeriod($ctx['school'], '2026-09');
    $invoice = \App\Models\Invoice::where('student_id', $ctx['student']->id)->first();

    $this->actingAs($ctx['parent'])
        ->post(route('portal.invoice.pay', $invoice), ['method' => 'va', 'amount' => $invoice->remainingAmount()])
        ->assertRedirect();

    $payment = \App\Models\Payment::latest('id')->first();
    expect($payment)->not->toBeNull()->and($payment->va_number)->not->toBeNull();

    $this->actingAs($ctx['parent'])
        ->post(route('portal.payment.simulate', $payment))
        ->assertRedirect();

    expect($payment->fresh()->status->value)->toBe('paid')
        ->and($invoice->fresh()->status->value)->toBe('paid');
});
