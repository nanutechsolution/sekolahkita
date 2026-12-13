@extends('layouts.app', ['title' => 'Input Nilai Massal'])
@section('content')
    <h1 class="text-2xl font-black">Input Nilai Massal</h1>
    <p class="mt-1 text-sm text-slate-600">Satu layar untuk satu kelas + mata pelajaran. Isi Nilai Akhir, atau Pengetahuan & Keterampilan sekaligus (nilai akhir dihitung otomatis). Baris kosong dilewati. Semua perubahan tercatat di log audit.</p>

    @if (session('grade_errors'))
        <div class="mt-4 rounded-xl bg-amber-100 px-4 py-3 text-amber-900">
            <p class="font-semibold">Baris bermasalah:</p>
            <ul class="mt-1 list-disc pl-5 text-sm">@foreach (session('grade_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 rounded-2xl bg-white p-4 shadow-sm">
        <label class="text-sm font-semibold">Kelas
            <select name="class_id" onchange="this.form.submit()" class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                @foreach ($classes as $c)<option value="{{ $c->id }}" @selected($class && $class->id === $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold">Mata Pelajaran
            <select name="subject_id" onchange="this.form.submit()" class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected($subject && $subject->id === $s->id)>{{ $s->name }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold">Semester
            <select name="semester" onchange="this.form.submit()" class="ml-1 rounded-lg border-gray-300 px-3 py-2">
                <option value="1" @selected($semester === 1)>Semester 1</option>
                <option value="2" @selected($semester === 2)>Semester 2</option>
            </select>
        </label>
    </form>

    @if ($class && $subject)
        <form method="POST" action="{{ route('staff.grades.store') }}" class="mt-4 overflow-hidden rounded-2xl bg-white shadow-sm">
            @csrf
            <input type="hidden" name="class_id" value="{{ $class->id }}">
            <input type="hidden" name="subject_id" value="{{ $subject->id }}">
            <input type="hidden" name="semester" value="{{ $semester }}">
            <div class="divide-y">
                @foreach ($students as $student)
                    @php $grade = $existing[$student->id] ?? null; @endphp
                    <div class="px-4 py-3">
                        <p class="font-semibold">{{ $student->name }} <span class="text-xs font-normal text-slate-400">{{ $student->nisn ?: $student->nis }}</span></p>
                        <div class="mt-2 grid grid-cols-3 gap-2">
                            <label class="text-xs font-semibold text-slate-500">Pengetahuan
                                <input type="number" step="0.01" min="0" max="100" name="scores[{{ $student->id }}][knowledge_score]" value="{{ $grade?->knowledge_score }}" class="mt-1 w-full rounded-lg border-gray-300 px-2 py-2 text-sm">
                            </label>
                            <label class="text-xs font-semibold text-slate-500">Keterampilan
                                <input type="number" step="0.01" min="0" max="100" name="scores[{{ $student->id }}][skill_score]" value="{{ $grade?->skill_score }}" class="mt-1 w-full rounded-lg border-gray-300 px-2 py-2 text-sm">
                            </label>
                            <label class="text-xs font-semibold text-slate-500">Nilai Akhir
                                <input type="number" step="0.01" min="0" max="100" name="scores[{{ $student->id }}][score]" value="{{ $grade?->score }}" class="mt-1 w-full rounded-lg border-gray-300 px-2 py-2 text-sm">
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="border-t p-4">
                <button class="rounded-xl bg-teal-700 px-5 py-2.5 font-bold text-white">Simpan Semua Nilai</button>
            </div>
        </form>
    @else
        <p class="mt-4 rounded-2xl bg-white p-5 text-slate-600 shadow-sm">Pilih kelas dan mata pelajaran yang sudah dibuat operator.</p>
    @endif
@endsection
