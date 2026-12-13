<?php

use App\Livewire\AttendanceSheet;
use App\Models\Attendance;
use App\Models\AuditLog;
use Livewire\Livewire;

test('orang tua mengajukan keterangan sakit dan langsung muncul di lembar presensi wali kelas', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['parent'])
        ->post(route('portal.attendance.excuse'), [
            'student_id' => $ctx['student']->id,
            'date' => now()->toDateString(),
            'status' => 'sick',
            'notes' => 'Demam sejak semalam',
        ])
        ->assertRedirect();

    $attendance = Attendance::where('student_id', $ctx['student']->id)->first();
    expect($attendance)->not->toBeNull()
        ->and($attendance->status->value)->toBe('sick')
        ->and($attendance->notes)->toContain('portal');

    $this->actingAs($ctx['homeroomUser']);
    $component = Livewire::test(AttendanceSheet::class, ['classId' => $ctx['class']->id, 'date' => now()->toDateString()]);
    expect($component->get('statuses')[$ctx['student']->id])->toBe('sick');
});

test('orang tua tidak dapat mengajukan keterangan untuk anak orang lain', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['parent'])
        ->post(route('portal.attendance.excuse'), [
            'student_id' => $ctx['otherStudent']->id,
            'date' => now()->toDateString(),
            'status' => 'sick',
        ])
        ->assertNotFound();
});

test('manifest PWA tersedia dan valid', function () {
    $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
    expect($manifest['short_name'])->toBe('SekolahKita')
        ->and(file_exists(public_path('sw.js')))->toBeTrue()
        ->and(file_exists(public_path('icon.svg')))->toBeTrue();

    $this->get('/')->assertOk()->assertSee('manifest.webmanifest', false);
});

test('ganti kata sandi dari profil dan 2FA sukarela dapat dinonaktifkan operator', function () {
    $ctx = makeSchoolContext();
    $operator = enableTwoFactorFor($ctx['operator']);

    $this->actingAs($operator)
        ->withSession(['two_factor_verified_user_id' => $operator->id])
        ->post(route('profil.sandi.update'), [
            'current_password' => 'password',
            'password' => 'password-baru-xyz',
            'password_confirmation' => 'password-baru-xyz',
        ])
        ->assertRedirect();

    $this->actingAs($operator->fresh())
        ->withSession(['two_factor_verified_user_id' => $operator->id])
        ->post(route('profil.keamanan.disable'), ['code' => google2faCodeFor($operator)]);

    expect($operator->fresh()->two_factor_confirmed_at)->toBeNull();
});

test('peran wajib 2FA tidak dapat menonaktifkan 2FA', function () {
    $ctx = makeSchoolContext();
    $treasurer = enableTwoFactorFor($ctx['treasurer']);

    $this->actingAs($treasurer)
        ->withSession(['two_factor_verified_user_id' => $treasurer->id])
        ->post(route('profil.keamanan.disable'), ['code' => google2faCodeFor($treasurer)])
        ->assertStatus(422);

    expect($treasurer->fresh()->hasTwoFactorEnabled())->toBeTrue();
});

test('prune audit menghapus log lama saja', function () {
    $old = AuditLog::create(['action' => 'lama', 'created_at' => now()->subDays(800)]);
    AuditLog::whereKey($old->id)->update(['created_at' => now()->subDays(800)]);
    $new = AuditLog::create(['action' => 'baru']);

    $this->artisan('audit:prune', ['--days' => 730])->assertExitCode(0);

    expect(AuditLog::whereKey($old->id)->exists())->toBeFalse()
        ->and(AuditLog::whereKey($new->id)->exists())->toBeTrue();
});
