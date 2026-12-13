@extends('layouts.app', ['title' => 'Masuk'])
@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="text-2xl font-black">Masuk SekolahKita</h1>
        <p class="mt-1 text-sm text-slate-600">Gunakan email yang dibuatkan sekolah/yayasan Anda.</p>
        <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <label class="block">
                <span class="text-sm font-semibold">Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
            </label>
            <label class="block">
                <span class="text-sm font-semibold">Kata Sandi</span>
                <input type="password" name="password" required autocomplete="current-password" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
            </label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="rounded"> Ingat saya di perangkat ini</label>
            <div class="text-right"><a class="text-sm font-semibold text-teal-700 underline" href="{{ route('password.request') }}">Lupa kata sandi?</a></div>
            <button class="w-full rounded-xl bg-teal-700 px-4 py-3 font-bold text-white">Masuk</button>
        </form>
        <p class="mt-4 text-center text-sm">Belum punya akun sekolah? <a class="font-semibold text-teal-700 underline" href="{{ route('onboarding.create') }}">Daftar & coba 14 hari</a></p>
        <div class="mt-4 rounded-xl bg-white p-4 text-sm leading-6 shadow-sm">
            <p class="font-semibold">Akun demo (data fiktif)</p>
            <p>Setelah menjalankan seeder demo: <code>operator@demo.sekolahkita.id</code> / <code>password</code> (staf), <code>ortu@demo.sekolahkita.id</code> / <code>password</code> (orang tua).</p>
        </div>
    </div>
@endsection
