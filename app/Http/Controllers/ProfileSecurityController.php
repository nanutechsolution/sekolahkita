<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class ProfileSecurityController extends Controller
{
    public function setup(Request $request)
    {
        $user = $request->user();
        $google2fa = app(\PragmaRX\Google2FAQRCode\Google2FA::class);

        if (! $user->two_factor_secret) {
            $user->update(['two_factor_secret' => $google2fa->generateSecretKey()]);
            $user->refresh();
        }

        $qrCode = $google2fa->getQRCodeInline(
            config('app.name', 'SekolahKita'),
            $user->email,
            $user->two_factor_secret
        );

        return view('profil.keamanan', [
            'user' => $user,
            'qrCode' => $qrCode,
            'secret' => $user->two_factor_secret,
            'enabled' => $user->hasTwoFactorEnabled(),
        ]);
    }

    public function confirm(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'size:6']]);
        $user = $request->user();
        $google2fa = app(Google2FA::class);

        if (! $user->two_factor_secret || ! $google2fa->verifyKey($user->two_factor_secret, $data['code'], 1)) {
            return back()->withErrors(['code' => 'Kode 6 digit tidak cocok. Periksa aplikasi authenticator Anda, lalu coba lagi.']);
        }

        $recoveryCodes = collect(range(1, 8))->map(fn () => Str::upper(Str::random(5)).'-'.Str::upper(Str::random(5)))->all();
        $user->update([
            'two_factor_confirmed_at' => now(),
            'recovery_codes' => $recoveryCodes,
        ]);
        $request->session()->put('two_factor_verified_user_id', $user->id);

        return redirect($this->afterAuthRedirect($user))->with('success', 'Verifikasi dua langkah aktif. Simpan kode pemulihan berikut di tempat aman: '.implode(', ', $recoveryCodes));
    }

    public function showVerify()
    {
        return view('profil.verifikasi-2fa');
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'min:6']]);
        $user = $request->user();
        $google2fa = app(Google2FA::class);

        $valid = $user->two_factor_secret
            && (strlen($data['code']) === 6
                ? $google2fa->verifyKey($user->two_factor_secret, $data['code'], 1)
                : collect($user->recovery_codes ?? [])->contains($data['code']));

        if (! $valid) {
            return back()->withErrors(['code' => 'Kode tidak cocok. Gunakan kode 6 digit dari authenticator atau salah satu kode pemulihan.']);
        }

        if (strlen($data['code']) !== 6) {
            $remaining = collect($user->recovery_codes ?? [])->reject(fn ($c) => $c === $data['code'])->values()->all();
            $user->update(['recovery_codes' => $remaining]);
        }

        $request->session()->put('two_factor_verified_user_id', $user->id);

        return redirect($this->afterAuthRedirect($user))->with('success', 'Sesi terverifikasi.');
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->forceFill(['password' => $data['password']])->save();

        return back()->with('success', 'Kata sandi berhasil diubah.');
    }

    public function disableTwoFactor(Request $request)
    {
        $user = $request->user();
        abort_if($user->requiresTwoFactor(), 422, 'Peran Anda wajib memakai 2FA dan tidak dapat menonaktifkannya.');

        $data = $request->validate(['code' => ['required', 'string', 'size:6']]);
        $valid = $user->two_factor_secret
            && app(Google2FA::class)->verifyKey($user->two_factor_secret, $data['code'], 1);
        if (! $valid) {
            return back()->withErrors(['code' => 'Kode 6 digit tidak cocok.']);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'recovery_codes' => null,
        ])->save();
        $request->session()->forget('two_factor_verified_user_id');

        return back()->with('success', 'Verifikasi dua langkah dinonaktifkan untuk akun ini.');
    }

    protected function afterAuthRedirect($user): string
    {
        return $user->role->isStaff() ? '/admin' : route('portal');
    }
}
