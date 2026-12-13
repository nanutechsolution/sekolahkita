@extends('layouts.app', ['title' => 'Kode Pembayaran'])
@section('content')
    <div class="mx-auto max-w-lg">
        <h1 class="text-2xl font-black">Kode Pembayaran</h1>
        <div class="mt-4 rounded-2xl bg-white p-6 shadow-sm">
            <p class="text-sm text-slate-500">Status</p>
            <p class="text-xl font-black">{{ $payment->status->label() }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ $payment->invoice?->title ?? 'Langganan SekolahKita' }} · Rp{{ number_format($payment->amount, 0, ',', '.') }}</p>

            @if ($payment->va_number)
                <div class="mt-5 rounded-xl bg-slate-100 p-4">
                    <p class="text-sm text-slate-500">Nomor Virtual Account</p>
                    <p class="mt-1 select-all text-xl font-black tracking-wider">{{ $payment->va_number }}</p>
                </div>
            @endif
            @if ($payment->qr_payload)
                <div class="mt-5 rounded-xl bg-slate-100 p-4">
                    <p class="text-sm text-slate-500">Kode QRIS (teks payload sandbox)</p>
                    <p class="mt-1 break-all font-mono text-sm">{{ $payment->qr_payload }}</p>
                </div>
            @endif
            @if ($payment->receipt_number)
                <p class="mt-4 text-sm">Nomor kuitansi: <strong>{{ $payment->receipt_number }}</strong></p>
            @endif
            <p class="mt-3 text-xs text-slate-500">Referensi: {{ $payment->provider_ref }} · Berakhir {{ $payment->expires_at?->translatedFormat('d M Y H:i') }}</p>

            @if ($payment->status->value === 'pending')
                <form method="POST" action="{{ route('portal.payment.refresh', $payment) }}" class="mt-4">
                    @csrf
                    <button class="w-full rounded-xl bg-slate-900 px-4 py-3 font-bold text-white">Sudah Bayar? Periksa Status ke Gateway</button>
                </form>
            @endif
            @if ($sandbox && $payment->status->value === 'pending')
                <form method="POST" action="{{ route('portal.payment.simulate', $payment) }}" class="mt-5 border-t pt-4">
                    @csrf
                    <button class="w-full rounded-xl bg-amber-500 px-4 py-3 font-bold text-white">Sandbox: Simulasikan Pembayaran Berhasil</button>
                    <p class="mt-2 text-xs text-slate-500">Tombol ini hanya aktif di lingkungan sandbox (tidak di produksi) dan mengirim webhook bertanda tangan yang sama seperti gateway asli.</p>
                </form>
            @endif
            <a href="{{ route('portal.invoices') }}" class="mt-4 inline-block text-sm font-semibold text-teal-700 underline">Kembali ke daftar tagihan</a>
        </div>
    </div>
@endsection
