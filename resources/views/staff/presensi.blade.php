@extends('layouts.app', ['title' => 'Presensi Kelas'])
@section('content')
    <h1 class="text-2xl font-black">Presensi Kelas</h1>
    <p class="mt-1 text-sm text-slate-600">Satu layar untuk satu kelas — ubah yang tidak hadir saja, lalu simpan sekali. Orang tua siswa yang sakit/izin/alpa/terlambat menerima notifikasi WhatsApp.</p>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 shadow-sm">
        <label class="text-sm font-semibold">Kelas
            <select name="class_id" class="ml-1 rounded-lg border-gray-300 px-3 py-2" onchange="this.form.submit()">
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected($selectedClass && $selectedClass->id === $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold">Tanggal
            <input type="date" name="date" value="{{ $date }}" class="ml-1 rounded-lg border-gray-300 px-3 py-2" onchange="this.form.submit()">
        </label>
    </form>

    <div class="mt-4">
        <livewire:attendance-sheet :class-id="$selectedClass?->id" :date="$date" />
    </div>

    @if (($recap ?? collect())->isNotEmpty())
        <section class="mt-8 overflow-hidden rounded-2xl bg-white shadow-sm">
            <h2 class="border-b px-5 py-4 font-black">Rekap 30 Hari Terakhir (sampai {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('d M Y') }})</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50"><tr><th class="px-4 py-3">Siswa</th><th class="px-4 py-3">Hadir</th><th class="px-4 py-3">Sakit</th><th class="px-4 py-3">Izin</th><th class="px-4 py-3">Alpa</th><th class="px-4 py-3">Terlambat</th></tr></thead>
                    <tbody class="divide-y">
                        @foreach ($recap as $row)
                            <tr><td class="px-4 py-2 font-semibold">{{ $row['student']->name }}</td><td class="px-4 py-2">{{ $row['present'] }}</td><td class="px-4 py-2">{{ $row['sick'] }}</td><td class="px-4 py-2">{{ $row['permission'] }}</td><td class="px-4 py-2">{{ $row['absent'] }}</td><td class="px-4 py-2">{{ $row['late'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if (auth()->user()?->hasRole(\App\Enums\Role::Principal, \App\Enums\Role::Operator, \App\Enums\Role::FoundationAdmin, \App\Enums\Role::SuperAdmin))
        <section class="mt-8 rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-black">Kenaikan Kelas Massal</h2>
            <p class="mt-1 text-sm text-slate-600">Siswa aktif di kelas asal dengan rata-rata nilai tahun ajaran ini memenuhi ambang akan naik ke kelas tujuan. Siswa tanpa nilai tetap dinaikkan; riwayat setiap siswa tercatat.</p>
            <form method="POST" action="{{ route('staff.promotion.bulk') }}" class="mt-4 flex flex-wrap items-end gap-3" onsubmit="return confirm('Naikkan siswa yang lolos ambang ke kelas tujuan?')">
                @csrf
                <label class="text-sm font-semibold">Dari kelas
                    <select name="from_class_id" required class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                        @foreach ($classes as $class)<option value="{{ $class->id }}" @selected($selectedClass && $selectedClass->id === $class->id)>{{ $class->name }}</option>@endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold">Ke kelas
                    <select name="to_class_id" required class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                        @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold">Ambang rata-rata (0–100, kosongkan = pengaturan sekolah)
                    <input type="number" name="min_average" min="0" max="100" step="0.1" class="ml-1 w-24 rounded-lg border-gray-300 px-2 py-2">
                </label>
                <button class="rounded-xl bg-teal-700 px-4 py-2 font-semibold text-white">Proses Kenaikan</button>
            </form>
            @if (session('promo_result'))
                @php $result = session('promo_result'); @endphp
                @if ($result['skipped'])
                    <div class="mt-4 rounded-xl bg-amber-50 p-4 text-sm">
                        <p class="font-bold">Ditahan (tidak naik):</p>
                        <ul class="mt-1 list-disc pl-5">@foreach ($result['skipped'] as $s)<li>{{ $s['name'] }} — {{ $s['reason'] }}</li>@endforeach</ul>
                    </div>
                @endif
            @endif
        </section>
    @endif
@endsection
