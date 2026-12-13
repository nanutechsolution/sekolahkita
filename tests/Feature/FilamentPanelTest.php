<?php

use App\Filament\Resources\Students\Pages\ManageStudents;
use App\Filament\Widgets\SekolahKitaStats;
use App\Models\Student;
use Livewire\Livewire;

test('panel staf dapat dibuka operator dan menampilkan statistik', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['operator'])
        ->get('/admin')
        ->assertOk();

    // Stats widget is lazy-loaded; render it directly via Livewire.
    Livewire::test(SekolahKitaStats::class)
        ->assertSee('Siswa Aktif')
        ->assertSee('Tunggakan SPP');
});

test('daftar siswa di panel hanya menampilkan siswa tenant sendiri', function () {
    $a = makeSchoolContext();
    $b = makeSchoolContext();
    $a['student']->update(['name' => 'Siswa Sekolah A Unik']);
    $b['student']->update(['name' => 'Siswa Sekolah B Unik']);

    $this->actingAs($a['operator'])
        ->get('/admin/students')
        ->assertOk()
        ->assertSee($a['student']->name)
        ->assertDontSee($b['student']->name);
});

test('membuat siswa dari panel wajib persetujuan dan mencatat consent', function () {
    $ctx = makeSchoolContext();
    $this->actingAs($ctx['operator']);

    Livewire::test(ManageStudents::class)
        ->callAction('create', data: [
            'foundation_id' => $ctx['foundation']->id,
            'school_id' => $ctx['school']->id,
            'class_id' => $ctx['class']->id,
            'academic_year_id' => $ctx['year']->id,
            'name' => 'Siswa Panel',
            'status' => 'active',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
            'consent_given' => true,
            'consent_guardian_name' => 'Wali Panel',
        ])
        ->assertHasNoActionErrors();

    $student = Student::where('name', 'Siswa Panel')->first();
    expect($student)->not->toBeNull()
        ->and($student->hasParentalConsent())->toBeTrue()
        ->and($student->consents()->first()->guardian_name)->toBe('Wali Panel');
});

test('membuat siswa dari panel tanpa persetujuan ditolak', function () {
    $ctx = makeSchoolContext();
    $this->actingAs($ctx['operator']);

    Livewire::test(ManageStudents::class)
        ->callAction('create', data: [
            'foundation_id' => $ctx['foundation']->id,
            'school_id' => $ctx['school']->id,
            'name' => 'Siswa Tanpa Izin',
            'status' => 'active',
            'tuition_discount_percent' => 0,
            'tuition_discount_amount' => 0,
            'consent_given' => false,
            'consent_guardian_name' => '',
        ]);

    expect(Student::where('name', 'Siswa Tanpa Izin')->exists())->toBeFalse();
});
