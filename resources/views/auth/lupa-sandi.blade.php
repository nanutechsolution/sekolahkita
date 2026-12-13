@extends('layouts.app', ['title' => 'Lupa Kata Sandi'])
@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="text-2xl font-black">Lupa Kata Sandi</h1>
        <p class="mt-1 text-sm text-slate-600">Masukkan email akun Anda. Bila terdaftar, kami mengirim tautan untuk membuat kata sandi baru.</p>
        <form method="POST" action="{{ route('password.email') }}" class="mt-5 space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <label class="block"><span class="text-sm font-semibold">Email</span>
                <input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
            </label>
            <button class="w-full rounded-xl bg-teal-700 px-4 py-3 font-bold text-white">Kirim Tautan Reset</button>
        </form>
        <p class="mt-4 text-center text-sm"><a class="font-semibold text-teal-700 underline" href="{{ route('login') }}">Kembali masuk</a></p>
    </div>
@endsection
