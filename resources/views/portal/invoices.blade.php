@extends('layouts.app', ['title' => 'Tagihan'])
@section('content')
    <h1 class="text-2xl font-black">Tagihan SPP</h1>
    @if ($students->count() > 1)
        <form method="GET" class="mt-3 flex gap-2">
            <select name="student_id" class="rounded-lg border-gray-300 px-3 py-2" onchange="this.form.submit()">
                @foreach ($students as $s)<option value="{{ $s->id }}" @selected($s->id === $student->id)>{{ $s->name }}</option>@endforeach
            </select>
        </form>
    @endif
    <p class="mt-1 text-sm text-slate-600">{{ $student->name }} · {{ $student->school?->name }}</p>

    <div class="mt-5 space-y-3">
        @forelse ($invoices as $invoice)
            <article class="rounded-2xl bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold">{{ $invoice->title }} — {{ \Carbon\Carbon::createFromFormat('Y-m', $invoice->period)->translatedFormat('F Y') }}</h2>
                        <p class="text-sm text-slate-500">{{ $invoice->number }} · Jatuh tempo {{ $invoice->due_date?->translatedFormat('d M Y') }}</p>
                    </div>
                    <span class="rounded-full bg-teal-100 px-3 py-1 text-sm font-semibold text-teal-900">{{ $invoice->status->label() }}</span>
                </div>
                <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
                    <div><dt class="text-slate-500">Tagihan</dt><dd class="font-semibold">Rp{{ number_format($invoice->amount, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-slate-500">Potongan/Beasiswa</dt><dd class="font-semibold">Rp{{ number_format($invoice->discount_amount, 0, ',', '.') }}</dd></div>
                    <div><dt class="text-slate-500">Sisa</dt><dd class="font-black text-teal-800">Rp{{ number_format($invoice->remainingAmount(), 0, ',', '.') }}</dd></div>
                </dl>
                @if ($invoice->remainingAmount() > 0 && $invoice->status->value !== 'cancelled')
                    <form method="POST" action="{{ route('portal.invoice.pay', $invoice) }}" class="mt-4 flex flex-wrap items-end gap-2 border-t pt-4">
                        @csrf
                        <label class="text-sm">Bayar
                            <input type="number" name="amount" min="1" max="{{ $invoice->remainingAmount() }}" value="{{ $invoice->remainingAmount() }}" required class="ml-1 w-40 rounded-lg border-gray-300 px-2 py-2">
                        </label>
                        <select name="method" class="rounded-lg border-gray-300 px-2 py-2">
                            <option value="va">Virtual Account (VA)</option>
                            <option value="qris">QRIS</option>
                        </select>
                        <button class="rounded-xl bg-teal-700 px-4 py-2 font-semibold text-white">Buat Kode Bayar</button>
                    </form>
                    <p class="mt-2 text-xs text-slate-500">Pembayaran tunai dapat dilakukan di loket sekolah dengan membawa nomor tagihan.</p>
                @endif
                @if ($invoice->payments->count())
                    <ul class="mt-3 space-y-1 text-sm text-slate-600">
                        @foreach ($invoice->payments as $p)
                            <li>{{ $p->method->label() }} · Rp{{ number_format($p->amount, 0, ',', '.') }} · {{ $p->status->label() }} @if($p->receipt_number)· {{ $p->receipt_number }}@endif</li>
                        @endforeach
                    </ul>
                @endif
            </article>
        @empty
            <p class="rounded-2xl bg-white p-5 text-slate-600 shadow-sm">Belum ada tagihan. Tagihan bulanan dibuat sekolah.</p>
        @endforelse
    </div>
@endsection
