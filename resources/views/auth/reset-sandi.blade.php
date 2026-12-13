@extends('layouts.app', ['title' => 'Reset Kata Sandi'])
@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="text-2xl font-black">Buat Kata Sandi Baru</h1>
        <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label class="block"><span class="text-sm font-semibold">Email</span>
                <input type="email" name="email" value="{{ old('email', $email) }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
            </label>
            <label class="block"><span class="text-sm font-semibold">Kata sandi baru (min. 8)</span>
                <input type="password" name="password" required autocomplete="new-password" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
            </label>
            <label class="block"><span class="text-sm font-semibold">Ulangi kata sandi baru</span>
                <input type="password" name="password_confirmation" required autocomplete="new-password" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
            </label>
            <button class="w-full rounded-xl bg-teal-700 px-4 py-3 font-bold text-white">Simpan Kata Sandi Baru</button>
        </form>
    </div>
@endsection
