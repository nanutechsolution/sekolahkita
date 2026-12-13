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
@endsection
