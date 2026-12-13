@extends('layouts.app', ['title' => 'Keamanan / 2FA'])
@section('content')
    <div class="mx-auto max-w-lg">
        <h1 class="text-2xl font-black">Verifikasi Dua Langkah (2FA)</h1>
        <p class="mt-1 text-sm leading-6 text-slate-600">Admin yayasan, kepala sekolah, dan bendahara wajib memakai aplikasi authenticator (Google/Microsoft Authenticator atau sejenis). Kode rahasia tersimpan terenkripsi.</p>

        @if ($enabled)
            <div class="mt-5 rounded-2xl bg-emerald-100 p-5 font-semibold text-emerald-900">2FA aktif untuk akun ini. Setiap sesi baru akan diminta kode 6 digit.</div>
        @else
            <div class="mt-5 rounded-2xl bg-white p-6 shadow-sm">
                <h2 class="font-bold">1. Pindai kode QR berikut</h2>
                <div class="mt-3 flex justify-center">{!! $qrCode !!}</div>
                <p class="mt-3 text-center text-sm text-slate-600">Atau masukkan kunci ini manual:</p>
                <p class="mt-1 select-all break-all rounded-lg bg-slate-100 p-3 text-center font-mono">{{ $secret }}</p>

                <h2 class="mt-6 font-bold">2. Masukkan kode 6 digit dari aplikasi</h2>
                <form method="POST" action="{{ route('profil.keamanan.confirm') }}" class="mt-3 flex gap-2">
                    @csrf
                    <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required placeholder="123456" class="w-full rounded-lg border-gray-300 px-3 py-2.5 text-center text-lg tracking-widest">
                    <button class="rounded-xl bg-teal-700 px-4 py-2.5 font-bold text-white">Aktifkan</button>
                </form>
            </div>
        @endif
    </div>
@endsection
