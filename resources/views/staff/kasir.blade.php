@extends('layouts.app', ['title' => 'Kasir SPP'])
@section('content')
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="mb-4 flex flex-wrap gap-3 rounded-2xl bg-white px-5 py-4 shadow-sm text-sm print:hidden">
        <p>Hari ini diterima tunai: <strong>Rp{{ number_format($cashToday, 0, ',', '.') }}</strong></p>
        <p>Refund hari ini: <strong>Rp{{ number_format($refundToday, 0, ',', '.') }}</strong></p>
        <p class="font-black text-teal-800">Setoran bersih hari ini: Rp{{ number_format($cashNetToday, 0, ',', '.') }}</p>
    </div>
    <h1 class="text-2xl font-black">Kasir SPP — Tunai di Loket</h1>
            <p class="text-sm text-slate-600">Cari nama siswa, NISN, atau nomor tagihan. Nominal maksimal adalah sisa tagihan.</p>
        </div>
        <form method="POST" action="{{ route('staff.invoices.generate') }}" class="flex items-end gap-2 rounded-2xl bg-white p-3 shadow-sm">
            @csrf
            <label class="text-sm font-semibold">Buat tagihan periode
                <input name="period" value="{{ now()->format('Y-m') }}" pattern="\d{4}-\d{2}" class="ml-1 w-28 rounded-lg border-gray-300 px-2 py-2" required>
            </label>
            <button class="rounded-lg bg-teal-700 px-3 py-2 font-semibold text-white">Buat Semua</button>
        </form>
    </div>

    <form method="GET" class="mt-4 flex gap-2">
        <input name="q" value="{{ $q }}" placeholder="Nama siswa / NISN / nomor tagihan" class="w-full rounded-xl border-gray-300 px-4 py-3">
        <button class="rounded-xl bg-slate-900 px-4 py-3 font-semibold text-white">Cari</button>
    </form>

    <div class="mt-5 space-y-3">
        @forelse ($invoices as $invoice)
            <article class="rounded-2xl bg-white p-5 shadow-sm">
                <div class="flex flex-wrap justify-between gap-2">
                    <div>
                        <p class="font-bold">{{ $invoice->student?->name }} <span class="font-normal text-slate-500">· {{ $invoice->student?->schoolClass?->name }}</span></p>
                        <p class="text-sm text-slate-500">{{ $invoice->number }} · {{ $invoice->title }} {{ $invoice->period }} · Jatuh tempo {{ $invoice->due_date?->translatedFormat('d M Y') }}</p>
                    </div>
                    <p class="text-right"><span class="block text-sm text-slate-500">Sisa</span><span class="text-xl font-black text-teal-800">Rp{{ number_format($invoice->remainingAmount(), 0, ',', '.') }}</span></p>
                </div>
                <form method="POST" action="{{ route('staff.kasir.cash', $invoice) }}" class="mt-3 flex flex-wrap gap-2 border-t pt-3">
                    @csrf
                    <input type="number" name="amount" min="1" max="{{ $invoice->remainingAmount() }}" value="{{ $invoice->remainingAmount() }}" required class="w-44 rounded-lg border-gray-300 px-3 py-2" aria-label="Nominal tunai">
                    <button class="rounded-xl bg-teal-700 px-4 py-2 font-semibold text-white">Catat Tunai & Terbitkan Kuitansi</button>
                </form>
            </article>
        @empty
            <p class="rounded-2xl bg-white p-5 text-slate-600 shadow-sm">Tidak ada tagihan terbuka yang cocok.</p>
        @endforelse
    </div>
@endsection
