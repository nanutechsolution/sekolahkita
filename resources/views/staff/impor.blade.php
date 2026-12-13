@extends('layouts.app', ['title' => 'Impor Siswa'])
@section('content')
    <h1 class="text-2xl font-black">Impor Data Siswa (Excel)</h1>
    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Baris yang benar langsung masuk. Baris yang salah <strong>tidak disimpan</strong> dan alasannya ditulis per baris (nomor baris, kolom, sebab). Kolom <code>persetujuan</code> wajib diisi <code>ya</code> dan <code>nama_wali_persetujuan</code> wajib ada — persetujuan orang tua untuk data anak (UU PDP).</p>

    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('staff.import.store') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <label class="block"><span class="text-sm font-semibold">Tahun ajaran</span>
                <select name="academic_year_id" class="mt-1 w-full rounded-lg border-gray-300 px-3 py-2.5">
                    <option value="">Otomatis dari kelas</option>
                    @foreach ($years as $year)<option value="{{ $year->id }}">{{ $year->name }} — {{ $year->school?->name }}</option>@endforeach
                </select>
            </label>
            <label class="block"><span class="text-sm font-semibold">Berkas Excel/CSV</span>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2.5">
            </label>
            <button class="w-full rounded-xl bg-teal-700 px-4 py-3 font-bold text-white">Impor Sekarang</button>
        </form>

        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-bold">Unduhan</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a class="font-semibold text-teal-700 underline" href="{{ route('staff.import.template') }}">Template siswa (.xlsx)</a> — isi kolom sesuai judul.</li>
                <li><a class="font-semibold text-teal-700 underline" href="{{ route('staff.export.students') }}">Ekspor data siswa saat ini (.xlsx)</a></li>
            </ul>
            <h3 class="mt-5 font-bold">Kolom template</h3>
            <p class="mt-1 break-all font-mono text-xs leading-5 text-slate-600">nis, nisn, nama, jenis_kelamin (L/P), tempat_lahir, tanggal_lahir (YYYY-MM-DD), alamat, nama_orang_tua, hp_orang_tua, email_orang_tua, nama_kelas, persetujuan (ya), nama_wali_persetujuan</p>
            <p class="mt-3 text-sm text-slate-600">Kelas harus sudah dibuat di Panel sebelum impor. NISN yang sudah ada di sekolah ini akan ditolak dengan pesan jelas.</p>
        </div>
    </div>

    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('staff.import.teachers') }}" enctype="multipart/form-data" class="space-y-4 rounded-2xl bg-white p-6 shadow-sm">
            @csrf
            <h2 class="font-bold">Impor Guru (Excel)</h2>
            <p class="text-sm text-slate-600">Kolom: <code>nama, email, nip</code>. Akun guru dibuat otomatis; tautan atur kata sandi dikirim ke email guru.</p>
            <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full rounded-lg border border-gray-300 px-3 py-2.5">
            <div class="flex flex-wrap gap-2">
                <button class="rounded-xl bg-teal-700 px-4 py-2.5 font-bold text-white">Impor Guru</button>
                <a href="{{ route('staff.import.teachers.template') }}" class="rounded-xl bg-slate-100 px-4 py-2.5 font-semibold">Unduh Template Guru</a>
            </div>
        </form>
    </div>

    @if (session('import_result'))
        @php $result = session('import_result'); @endphp
        <div class="mt-5 rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="font-bold">Hasil impor: {{ $result['imported'] }} siswa masuk, {{ count($result['errors']) }} masalah ditemukan.</h2>
            @if ($result['errors'])
                <table class="mt-3 w-full text-left text-sm">
                    <thead><tr class="border-b"><th class="py-2">Baris</th><th class="py-2">Kolom</th><th class="py-2">Pesan</th></tr></thead>
                    <tbody class="divide-y">
                        @foreach ($result['errors'] as $error)
                            <tr><td class="py-2">{{ $error['row'] }}</td><td class="py-2 font-mono">{{ $error['field'] }}</td><td class="py-2">{{ $error['message'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-3 text-sm text-slate-600">Perbaiki baris di atas pada berkas Excel, lalu impor ulang. Baris yang sudah masuk tidak akan menjadi dobel selama NISN sama.</p>
            @endif
        </div>
    @endif
@endsection
