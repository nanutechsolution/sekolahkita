@extends('layouts.app', ['title' => 'Presensi'])
@section('content')
    <h1 class="text-2xl font-black">Presensi {{ $student->name }}</h1>
    @if ($students->count() > 1)
        <form method="GET" class="mt-3"><select name="student_id" class="rounded-lg border-gray-300 px-3 py-2" onchange="this.form.submit()">
            @foreach ($students as $s)<option value="{{ $s->id }}" @selected($s->id === $student->id)>{{ $s->name }}</option>@endforeach
        </select></form>
    @endif
    <form method="POST" action="{{ route('portal.attendance.excuse') }}" class="mt-5 space-y-3 rounded-2xl bg-white p-5 shadow-sm">
        @csrf
        <input type="hidden" name="student_id" value="{{ $student->id }}">
        <h2 class="font-bold">Ajukan Keterangan Tidak Hadir</h2>
        <p class="text-sm text-slate-600">Sampaikan hari ini (atau maks. 7 hari terakhir) bila anak sakit/izin. Wali kelas langsung melihatnya di lembar presensi.</p>
        <div class="flex flex-wrap items-end gap-2">
            <label class="text-sm font-semibold">Tanggal
                <input type="date" name="date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="ml-1 rounded-lg border-gray-300 px-2 py-2">
            </label>
            <select name="status" class="rounded-lg border-gray-300 px-2 py-2">
                <option value="sick">Sakit</option>
                <option value="permission">Izin</option>
            </select>
            <input type="text" name="notes" maxlength="280" placeholder="Keterangan singkat (opsional)" class="w-full rounded-lg border-gray-300 px-3 py-2 sm:w-64">
            <button class="rounded-xl bg-teal-700 px-4 py-2 font-semibold text-white">Kirim ke Wali Kelas</button>
        </div>
    </form>

    <div class="mt-5 overflow-hidden rounded-2xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 hidden sm:table-cell">Catatan</th></tr></thead>
            <tbody class="divide-y">
                @forelse ($attendances as $a)
                    <tr><td class="px-4 py-3">{{ $a->date->translatedFormat('l, d M Y') }}</td><td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold">{{ $a->status->label() }}</span></td><td class="px-4 py-3 hidden text-slate-500 sm:table-cell">{{ $a->notes }}</td></tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-5 text-slate-600">Belum ada catatan presensi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $attendances->links() }}</div>
@endsection
