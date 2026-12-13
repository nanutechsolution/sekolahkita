@extends('layouts.app', ['title' => 'Piutang SPP'])
@section('content')
    <h1 class="text-2xl font-black">Piutang SPP (Tunggakan)</h1>
    <p class="mt-1 text-sm text-slate-600">Total belum tertagih: <strong>Rp{{ number_format($totalRemaining, 0, ',', '.') }}</strong> dari {{ $arrears->count() }} tagihan terbuka.</p>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($buckets as $bucket)
            <div class="rounded-2xl bg-white p-4 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ $bucket['label'] }}</p>
                <p class="mt-1 text-xl font-black">{{ $bucket['count'] }} tagihan</p>
                <p class="text-sm text-red-700">Rp{{ number_format($bucket['amount'], 0, ',', '.') }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-5 space-y-3">
        @forelse ($arrears as $invoice)
            <article class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm">
                <div>
                    <p class="font-bold">{{ $invoice->student?->name }} <span class="font-normal text-slate-500">· {{ $invoice->student?->schoolClass?->name }}</span></p>
                    <p class="text-sm text-slate-500">{{ $invoice->number }} · Periode {{ $invoice->period }} · Jatuh tempo {{ $invoice->due_date?->translatedFormat('d M Y') }} · HP {{ $invoice->student?->parent_phone }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <p class="font-black text-red-700">Rp{{ number_format($invoice->remainingAmount(), 0, ',', '.') }}</p>
                    <form method="POST" action="{{ route('staff.arrears.remind', $invoice) }}">
                        @csrf
                        <button class="rounded-lg bg-amber-500 px-3 py-2 text-sm font-semibold text-white">Ingatkan via WA/Email</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="rounded-2xl bg-white p-5 text-slate-600 shadow-sm">Tidak ada tagihan terbuka. Kerja bagus!</p>
        @endforelse
    </div>
@endsection
