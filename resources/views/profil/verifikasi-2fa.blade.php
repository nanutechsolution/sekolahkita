@extends('layouts.app', ['title' => 'Verifikasi 2FA'])
@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="text-2xl font-black">Masukkan kode verifikasi</h1>
        <p class="mt-1 text-sm text-slate-600">Buka aplikasi authenticator Anda dan masukkan kode 6 digit terbaru, atau satu kode pemulihan.</p>
        <form method="POST" action="{{ route('profil.keamanan.verify.attempt') }}" class="mt-5 space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <input name="code" inputmode="numeric" autocomplete="one-time-code" required placeholder="123456" class="w-full rounded-lg border-gray-300 px-3 py-3 text-center text-xl tracking-widest">
            <button class="w-full rounded-xl bg-teal-700 px-4 py-3 font-bold text-white">Verifikasi & Lanjutkan</button>
        </form>
    </div>
@endsection
