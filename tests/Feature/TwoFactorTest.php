<?php

test('kepala sekolah tanpa 2FA diarahkan ke setup sebelum masuk panel', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['principal'])
        ->get('/admin')
        ->assertRedirect(route('profil.keamanan.setup'));
});

test('setup 2FA: kode salah ditolak, kode benar mengaktifkan', function () {
    $ctx = makeSchoolContext();
    $user = $ctx['principal'];

    $this->actingAs($user)->get(route('profil.keamanan.setup'))->assertOk();
    $secret = $user->fresh()->two_factor_secret;
    expect($secret)->not->toBeEmpty();

    $this->actingAs($user)
        ->post(route('profil.keamanan.confirm'), ['code' => '000000'])
        ->assertSessionHasErrors('code');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();

    $code = (new \PragmaRX\Google2FA\Google2FA)->getCurrentOtp($secret);
    $this->actingAs($user)
        ->post(route('profil.keamanan.confirm'), ['code' => $code])
        ->assertRedirect('/admin');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue()
        ->and($user->fresh()->recovery_codes)->toHaveCount(8);
});

test('bendahara dengan 2FA aktif wajib verifikasi per sesi', function () {
    $ctx = makeSchoolContext();
    $treasurer = enableTwoFactorFor($ctx['treasurer']);

    $this->actingAs($treasurer)
        ->get(route('staff.kasir'))
        ->assertRedirect(route('profil.keamanan.verify'));

    $this->actingAs($treasurer)
        ->post(route('profil.keamanan.verify.attempt'), ['code' => google2faCodeFor($treasurer)])
        ->assertRedirect('/admin');

    $this->actingAs($treasurer)
        ->withSession(['two_factor_verified_user_id' => $treasurer->id])
        ->get(route('staff.kasir'))
        ->assertOk();
});

test('operator tidak diwajibkan 2FA', function () {
    $ctx = makeSchoolContext();

    $this->actingAs($ctx['operator'])
        ->get(route('staff.presensi'))
        ->assertOk();
});
