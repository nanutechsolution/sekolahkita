@extends('layouts.app', ['title' => 'Alat Staf'])
@section('content')
    <h1 class="text-2xl font-black">Alat Staf</h1>
    <p class="mt-1 text-sm text-slate-600">Jalan pintas kerja harian di HP. Data mengikuti sekolah/yayasan Anda.</p>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @php
            $user = auth()->user();
            $cards = [
                ['Panel Sekolah (Filament)', '/admin', 'Kelola data induk, nilai, keuangan, dan pengguna.'],
                ['Presensi Kelas', route('staff.presensi'), 'Satu layar per kelas, sekali kirim, WA ke orang tua.'],
                ['Jadwal Saya Hari Ini', route('staff.jadwal'), 'Pelajaran hari ini untuk guru Anda.'],
            ];
            if ($user->hasRole(\App\Enums\Role::Treasurer, \App\Enums\Role::Principal, \App\Enums\Role::FoundationAdmin, \App\Enums\Role::SuperAdmin)) {
                $cards[] = ['Kasir SPP', route('staff.kasir'), 'Cari tagihan dan catat pembayaran tunai + kuitansi.'];
                $cards[] = ['Piutang SPP', route('staff.arrears'), 'Kelompok umur tunggakan dan tombol ingatkan orang tua.'];
            }
            if ($user->hasRole(\App\Enums\Role::Operator, \App\Enums\Role::Principal, \App\Enums\Role::FoundationAdmin, \App\Enums\Role::SuperAdmin)) {
                $cards[] = ['Impor Siswa', route('staff.import.form'), 'Unggah Excel dengan laporan error per baris.'];
            }
            if ($user->hasRole(\App\Enums\Role::Teacher, \App\Enums\Role::HomeroomTeacher, \App\Enums\Role::Principal, \App\Enums\Role::Operator, \App\Enums\Role::FoundationAdmin, \App\Enums\Role::SuperAdmin)) {
                $cards[] = ['Input Nilai Massal', route('staff.grades.entry'), 'Satu layar per kelas-mapel, simpan semua sekaligus.'];
            }
            $cards[] = ['Pusat Ekspor', route('staff.export.center'), 'Nilai, rekap presensi, tunggakan, rapor kelas, Dapodik.'];
        @endphp
        @foreach ($cards as [$title, $url, $desc])
            <a href="{{ $url }}" class="rounded-2xl bg-white p-5 shadow-sm transition hover:ring-2 hover:ring-teal-600">
                <h2 class="font-black text-teal-800">{{ $title }}</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">{{ $desc }}</p>
                <p class="mt-3 text-sm font-semibold text-teal-700">Buka →</p>
            </a>
        @endforeach
    </div>

    @if ($user->hasRole(\App\Enums\Role::FoundationAdmin, \App\Enums\Role::SuperAdmin))
        <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Langganan Yayasan</h2>
            <p class="mt-1 text-sm text-slate-600">Perpanjang paket atau periksa status trial/aktif yayasan.</p>
            <a href="{{ route('langganan') }}" class="mt-3 inline-block rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Buka Halaman Langganan</a>
        </section>
    @endif
@endsection
