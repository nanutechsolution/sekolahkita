@extends('layouts.app', ['title' => 'Kuitansi'])
@section('content')
    <div class="mx-auto max-w-lg rounded-2xl bg-white p-8 shadow-sm print:shadow-none">
        <p class="text-center text-sm font-semibold uppercase tracking-wide text-teal-800">Kuitansi Pembayaran</p>
        <h1 class="mt-1 text-center text-xl font-black">{{ $payment->school?->name ?? 'SekolahKita' }}</h1>
        <p class="text-center text-sm text-slate-500">{{ $payment->receipt_number }}</p>
        <dl class="mt-6 space-y-3 text-sm">
            <div class="flex justify-between border-b pb-2"><dt class="text-slate-500">Siswa</dt><dd class="font-semibold">{{ $payment->student?->name ?? '-' }}</dd></div>
            <div class="flex justify-between border-b pb-2"><dt class="text-slate-500">Tagihan</dt><dd class="font-semibold">{{ $payment->invoice?->number ?? '-' }} ({{ $payment->invoice?->period }})</dd></div>
            <div class="flex justify-between border-b pb-2"><dt class="text-slate-500">Metode</dt><dd class="font-semibold">{{ $payment->method->label() }}</dd></div>
            <div class="flex justify-between border-b pb-2"><dt class="text-slate-500">Tanggal</dt><dd class="font-semibold">{{ ($payment->paid_at ?? now())->translatedFormat('d M Y H:i') }} WIB</dd></div>
            <div class="flex justify-between border-b pb-2"><dt class="text-slate-500">Diterima oleh</dt><dd class="font-semibold">{{ $payment->receivedBy?->name ?? 'Sistem (online)' }}</dd></div>
            <div class="flex justify-between pt-2 text-base"><dt>Total dibayar</dt><dd class="font-black">Rp{{ number_format($payment->amount, 0, ',', '.') }}</dd></div>
            @if ($payment->invoice)
                <div class="flex justify-between"><dt class="text-slate-500">Sisa setelah pembayaran ini</dt><dd class="font-semibold">Rp{{ number_format($payment->invoice->remainingAmount(), 0, ',', '.') }}</dd></div>
            @endif
        </dl>
        <div class="mt-8 flex gap-2 print:hidden">
            <button onclick="window.print()" class="flex-1 rounded-xl bg-teal-700 px-4 py-3 font-bold text-white">Cetak Kuitansi</button>
            <a href="{{ route('staff.kasir') }}" class="flex-1 rounded-xl bg-slate-100 px-4 py-3 text-center font-semibold">Ke Kasir</a>
        </div>
    </div>
@endsection
