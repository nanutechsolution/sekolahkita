@extends('layouts.app', ['title' => 'Portal'])
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black">Halo, {{ $student->name }}</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $student->school?->name }} · {{ $student->schoolClass?->name ?? 'Belum masuk kelas' }} · {{ $student->academicYear?->name }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('portal.invoices') }}" class="rounded-xl bg-teal-700 px-4 py-2.5 font-semibold text-white">Lihat Tagihan</a>
            <a href="{{ route('portal.rapor', [$student, 1]) }}" class="rounded-xl bg-white px-4 py-2.5 font-semibold shadow-sm">Unduh Rapor</a>
            <a href="{{ route('portal.card', $student) }}" class="rounded-xl bg-white px-4 py-2.5 font-semibold shadow-sm">Kartu Siswa</a>
        </div>
    </div>

    @if (($announcements ?? collect())->isNotEmpty())
        <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Pengumuman Sekolah</h2>
            <ul class="mt-3 divide-y">
                @foreach ($announcements as $announcement)
                    <li class="py-3">
                        <p class="font-semibold">{{ $announcement->title }}</p>
                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-600">{{ $announcement->body }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ $announcement->published_at->translatedFormat('d M Y') }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Rata-rata nilai</p>
            <p class="mt-1 text-3xl font-black text-teal-800">{{ $average ?? '—' }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Tagihan belum lunas</p>
            <p class="mt-1 text-3xl font-black text-teal-800">{{ $invoices->whereNotIn('status', ['paid', 'cancelled'])->count() }}</p>
        </div>
        <div class="rounded-2xl bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Status terakhir</p>
            <p class="mt-1 text-lg font-bold">{{ $attendances->first()?->status->label() ?? 'Belum ada presensi' }}</p>
            @if ($attendances->first())<p class="text-sm text-slate-500">{{ $attendances->first()->date->translatedFormat('l, d M Y') }}</p>@endif
        </div>
    </div>

    <div class="mt-6 grid gap-4 lg:grid-cols-2">
        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Tagihan terbaru</h2>
            <ul class="mt-3 divide-y">
                @forelse ($invoices as $invoice)
                    <li class="flex items-center justify-between py-3">
                        <div><p class="font-semibold">{{ $invoice->title }} · {{ $invoice->period }}</p>
                            <p class="text-sm text-slate-500">Sisa Rp{{ number_format($invoice->remainingAmount(), 0, ',', '.') }} · Jatuh tempo {{ $invoice->due_date?->translatedFormat('d M Y') }}</p></div>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold">{{ $invoice->status->label() }}</span>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-600">Belum ada tagihan.</li>
                @endforelse
            </ul>
        </section>
        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Presensi terakhir</h2>
            <ul class="mt-3 divide-y">
                @forelse ($attendances as $a)
                    <li class="flex items-center justify-between py-3">
                        <span>{{ $a->date->translatedFormat('l, d M Y') }}</span>
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-sm font-semibold">{{ $a->status->label() }}</span>
                    </li>
                @empty
                    <li class="py-3 text-sm text-slate-600">Belum ada catatan presensi.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
