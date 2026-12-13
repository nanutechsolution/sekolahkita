@extends('layouts.app', ['title' => 'Nilai'])
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black">Nilai {{ $student->name }}</h1>
            <p class="text-sm text-slate-600">{{ $student->schoolClass?->name }} · Rata-rata semester {{ $semester }}: <strong>{{ $average ?? '—' }}</strong></p>
        </div>
        <div class="flex gap-2">
            <form method="GET" class="flex gap-2">
                @if ($students->count() > 1)
                    <select name="student_id" class="rounded-lg border-gray-300 px-2 py-2" onchange="this.form.submit()">
                        @foreach ($students as $s)<option value="{{ $s->id }}" @selected($s->id === $student->id)>{{ $s->name }}</option>@endforeach
                    </select>
                @endif
                <select name="semester" class="rounded-lg border-gray-300 px-2 py-2" onchange="this.form.submit()">
                    <option value="1" @selected($semester === 1)>Semester 1</option>
                    <option value="2" @selected($semester === 2)>Semester 2</option>
                </select>
            </form>
            <a href="{{ route('portal.rapor', [$student, $semester]) }}" class="rounded-xl bg-teal-700 px-4 py-2 font-semibold text-white">Unduh Rapor PDF</a>
            <a href="{{ route('portal.transcript', $student) }}" class="rounded-xl bg-white px-4 py-2 font-semibold shadow-sm">Transkrip Semua Tahun</a>
        </div>
    </div>
    <div class="mt-5 overflow-hidden rounded-2xl bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50"><tr><th class="px-4 py-3">Mata Pelajaran</th><th class="px-4 py-3">Nilai</th><th class="px-4 py-3">Predikat</th><th class="px-4 py-3">Ketuntasan</th><th class="px-4 py-3 hidden sm:table-cell">Catatan</th></tr></thead>
            <tbody class="divide-y">
                @forelse ($grades as $grade)
                    <tr><td class="px-4 py-3 font-semibold">{{ $grade->subject?->name }}</td><td class="px-4 py-3">{{ rtrim(rtrim(number_format($grade->score, 2, '.', ''), '0'), '.') }}</td><td class="px-4 py-3">{{ $grade->predicate() }}</td><td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 font-semibold {{ $grade->isComplete() ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">{{ $grade->completionLabel() }}</span></td><td class="px-4 py-3 hidden text-slate-500 sm:table-cell">{{ $grade->notes }}</td></tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-5 text-slate-600">Belum ada nilai untuk semester ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
