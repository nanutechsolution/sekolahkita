@extends('layouts.app', ['title' => 'Daftar Sekolah'])
@section('content')
    <div class="mx-auto max-w-xl">
        <h1 class="text-2xl font-black">Daftar sekolah Anda</h1>
        <p class="mt-1 text-sm text-slate-600">Trial 14 hari gratis. Yayasan, sekolah pertama, akun admin, dan tahun ajaran pertama dibuat otomatis.</p>
        <form method="POST" action="{{ route('onboarding.store') }}" class="mt-5 space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <label class="block"><span class="text-sm font-semibold">Nama yayasan</span>
                <input name="foundation_name" value="{{ old('foundation_name') }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5" placeholder="mis. Yayasan Pendidikan Nusantara">
            </label>
            <label class="block"><span class="text-sm font-semibold">Nama sekolah pertama</span>
                <input name="school_name" value="{{ old('school_name') }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5" placeholder="mis. SMP Nusantara">
            </label>
            <label class="block"><span class="text-sm font-semibold">Jenjang</span>
                <select name="level" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                    @foreach (['sd' => 'SD', 'smp' => 'SMP', 'sma' => 'SMA', 'smk' => 'SMK', 'lainnya' => 'Lainnya'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('level', 'smp') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block"><span class="text-sm font-semibold">Nama admin yayasan</span>
                    <input name="admin_name" value="{{ old('admin_name') }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                </label>
                <label class="block"><span class="text-sm font-semibold">Email admin</span>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                </label>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block"><span class="text-sm font-semibold">Kata sandi (min. 8)</span>
                    <input type="password" name="admin_password" required autocomplete="new-password" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                </label>
                <label class="block"><span class="text-sm font-semibold">Ulangi kata sandi</span>
                    <input type="password" name="admin_password_confirmation" required autocomplete="new-password" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                </label>
            </div>
            <input type="hidden" name="plan_slug" value="{{ request('plan', 'pro') }}">
            <button class="w-full rounded-xl bg-teal-700 px-4 py-3 font-bold text-white">Buat & Mulai Trial 14 Hari</button>
            <p class="text-xs leading-5 text-slate-500">Dengan mendaftar, yayasan menyetujui <a class="underline" href="{{ route('legal.syarat') }}">Syarat Layanan</a> dan <a class="underline" href="{{ route('legal.privasi') }}">Kebijakan Privasi</a> (draf). Data siswa anak hanya disimpan dengan persetujuan orang tua/wali.</p>
        </form>
    </div>
@endsection
