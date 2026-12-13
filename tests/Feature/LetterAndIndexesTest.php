<?php

use Illuminate\Support\Facades\Schema;

test('operator dapat mengunduh surat keterangan aktif PDF', function () {
    $ctx = makeSchoolContext();

    $response = $this->actingAs($ctx['operator'])->get(route('staff.letter.active', $ctx['student']));
    $response->assertOk();
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

test('orang tua dapat mengunduh surat anaknya sendiri tetapi bukan anak lain', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['parent'])->get(route('staff.letter.active', $ctx['student']))->assertOk();
    $this->actingAs($ctx['parent'])->get(route('staff.letter.active', $ctx['otherStudent']))->assertForbidden();
});

test('index performa kolom keuangan dan akademik terpasang', function () {
    expect(Schema::hasIndex('invoices', 'invoices_school_status_due_idx'))->toBeTrue()
        ->and(Schema::hasIndex('payments', 'payments_school_status_paid_idx'))->toBeTrue()
        ->and(Schema::hasIndex('grades', 'grades_student_semester_idx'))->toBeTrue();
});
