@extends('layouts.app', ['title' => 'Pusat Ekspor'])
@section('content')
    <h1 class="text-2xl font-black">Pusat Ekspor Data</h1>
    <p class="mt-1 text-sm text-slate-600">Unduh Excel untuk keperluan sekolah/yayasan (termasuk format serumpun Dapodik). Data selalu terbatas pada sekolah/yayasan Anda.</p>

    <section class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="font-bold">Rapor PDF Satu Kelas (semua siswa)</h2>
        <p class="mt-1 text-sm text-slate-600">Satu PDF gabungan, satu halaman per siswa — untuk dibagikan/dicetak per kelas.</p>
        <form method="GET" class="mt-3 flex flex-wrap items-end gap-3" onsubmit="window.open('{{ url('/staf/rapor-kelas') }}/' + this.class_id.value + '/' + this.semester.value, '_blank'); return false;">
            <label class="text-sm font-semibold">Kelas
                <select name="class_id" required class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                    @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                </select>
            </label>
            <label class="text-sm font-semibold">Semester
                <select name="semester" class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                    <option value="1">Semester 1</option><option value="2">Semester 2</option>
                </select>
            </label>
            <button class="rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Unduh Rapor Kelas (PDF)</button>
        </form>
    </section>

    <section class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="font-bold">Kartu Siswa Satu Kelas (PDF + QR)</h2>
        <form method="GET" class="mt-3 flex flex-wrap items-end gap-3" onsubmit="window.open('{{ url('/staf/kartu-kelas') }}/' + this.class_id.value, '_blank'); return false;">
            <label class="text-sm font-semibold">Kelas
                <select name="class_id" required class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                    @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                </select>
            </label>
            <button class="rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Unduh Kartu Kelas (PDF)</button>
        </form>
        <p class="mt-2 text-sm text-slate-600">Surat keterangan aktif per siswa: buka Panel → Siswa → salin tautan surat, atau dari data siswa.</p>
    </section>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-bold">Data Siswa & Guru</h2>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('staff.export.students') }}" class="rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Ekspor Siswa (.xlsx)</a>
                <a href="{{ route('staff.export.teachers') }}" class="rounded-lg bg-slate-900 px-4 py-2 font-semibold text-white">Ekspor Guru (.xlsx)</a>
                <a href="{{ route('staff.export.dapodik') }}" class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">Ekspor Gabungan Dapodik-Style (.xlsx)</a>
                <a href="{{ route('staff.export.audit') }}" class="rounded-lg bg-slate-700 px-4 py-2 font-semibold text-white">Ekspor Log Audit (.xlsx)</a>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-bold">Tunggakan SPP</h2>
            <p class="mt-1 text-sm text-slate-600">Daftar tagihan belum lunas beserta nomor HP orang tua untuk ditindaklanjuti.</p>
            <a href="{{ route('staff.export.arrears') }}" class="mt-3 inline-block rounded-lg bg-red-700 px-4 py-2 font-semibold text-white">Ekspor Tunggakan (.xlsx)</a>
        </section>

        <form method="GET" action="{{ route('staff.export.grades') }}" class="space-y-3 rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-bold">Nilai per Semester</h2>
            <label class="block text-sm font-semibold">Kelas (kosongkan = semua)
                <select name="class_id" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                    <option value="">Semua kelas</option>
                    @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold">Semester
                <select name="semester" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                    <option value="1">Semester 1</option><option value="2">Semester 2</option>
                </select>
            </label>
            <button class="rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Unduh Nilai (.xlsx)</button>
        </form>

        <form method="GET" action="{{ route('staff.export.attendance') }}" class="space-y-3 rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-bold">Rekap Presensi</h2>
            <label class="block text-sm font-semibold">Kelas
                <select name="class_id" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                    @foreach ($classes as $class)<option value="{{ $class->id }}">{{ $class->name }}</option>@endforeach
                </select>
            </label>
            <div class="grid grid-cols-2 gap-3">
                <label class="block text-sm font-semibold">Dari tanggal
                    <input type="date" name="start_date" value="{{ now()->startOfMonth()->toDateString() }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                </label>
                <label class="block text-sm font-semibold">Sampai tanggal
                    <input type="date" name="end_date" value="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                </label>
            </div>
            <button class="rounded-lg bg-teal-700 px-4 py-2 font-semibold text-white">Unduh Rekap (.xlsx)</button>
        </form>
    </div>
@endsection
