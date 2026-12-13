<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin yayasan / kepala sekolah / bendahara wajib 2FA TOTP:
 * belum aktif -> setup; sudah aktif tapi sesi belum terverifikasi -> challenge.
 */
class RequireTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->requiresTwoFactor()) {
            return $next($request);
        }

        if ($request->routeIs('profil.keamanan*')) {
            return $next($request);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('profil.keamanan.setup')
                ->with('warning', 'Akun dengan peran ini wajib mengaktifkan verifikasi dua langkah (2FA) sebelum melanjutkan.');
        }

        if ($request->session()->get('two_factor_verified_user_id') !== $user->id) {
            return redirect()->route('profil.keamanan.verify')
                ->with('warning', 'Masukkan kode 2FA untuk melanjutkan sesi ini.');
        }

        return $next($request);
    }
}
