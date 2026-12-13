<?php

use App\Models\Announcement;
use App\Models\StudentDocument;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('operator mengunggah dokumen privat dan orang tua pemilik dapat mengunduhnya', function () {
    Storage::fake('local');
    $ctx = makeSchoolContext();

    $response = $this->actingAs($ctx['operator'])->post(
        route('staff.documents.store', $ctx['student']),
        [
            'title' => 'Kartu Keluarga.pdf',
            'category' => 'dokumen_pendukung',
            'file' => UploadedFile::fake()->create('kk.pdf', 120, 'application/pdf'),
        ]
    );
    $response->assertRedirect();

    $document = StudentDocument::where('student_id', $ctx['student']->id)->first();
    expect($document)->not->toBeNull()
        ->and(Storage::disk('local')->exists($document->path))->toBeTrue();

    $this->actingAs($ctx['parent'])
        ->get(route('documents.download', $document))
        ->assertOk();
});

test('orang tua lain tidak dapat mengunduh dokumen siswa orang lain', function () {
    Storage::fake('local');
    $a = makeSchoolContext();
    $b = makeSchoolContext();

    $this->actingAs($a['operator'])->post(
        route('staff.documents.store', $a['student']),
        [
            'title' => 'Rapor.pdf',
            'category' => 'dokumen_pendukung',
            'file' => UploadedFile::fake()->create('rapor.pdf', 50, 'application/pdf'),
        ]
    );
    $document = StudentDocument::first();

    // Tenant scope hides the document entirely (404 rather than leaking its existence)
    $this->actingAs($b['parent'])
        ->get(route('documents.download', $document))
        ->assertNotFound();
});

test('pengumuman tampil di portal sesuai audiens dan kedaluwarsa', function () {
    $ctx = makeSchoolContext();
    $mk = fn ($title, $audience, $expires = null) => Announcement::create([
        'foundation_id' => $ctx['foundation']->id,
        'school_id' => $ctx['school']->id,
        'title' => $title,
        'body' => 'Isi '.$title,
        'audience' => $audience,
        'published_at' => now()->subDay(),
        'expires_at' => $expires,
        'created_by' => $ctx['principal']->id,
    ]);

    $mk('Libur Nasional', 'all');
    $mk('Khusus Orang Tua', 'parent');
    $mk('Khusus Siswa', 'student');
    $mk('Sudah Lewat', 'all', now()->subDay());

    $this->actingAs($ctx['parent'])
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Libur Nasional')
        ->assertSee('Khusus Orang Tua')
        ->assertDontSee('Khusus Siswa')
        ->assertDontSee('Sudah Lewat');

    $this->actingAs($ctx['studentUser'])
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('Khusus Siswa')
        ->assertDontSee('Khusus Orang Tua');
});
