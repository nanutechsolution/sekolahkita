@extends('layouts.app', ['title' => 'Langganan'])
@section('content')
    <h1 class="text-2xl font-black">Langganan {{ $foundation->name }}</h1>
    @if ($subscription)
        <div class="mt-3 rounded-2xl bg-white p-5 shadow-sm">
            <p>Status saat ini: <strong>{{ $subscription->status->label() }}</strong> · Paket {{ $subscription->plan?->name }}
                @if ($subscription->status->value === 'trial') · berakhir {{ $subscription->trial_ends_at?->translatedFormat('d M Y') }} @endif
                @if ($subscription->status->value === 'active') · periode sampai {{ $subscription->current_period_end?->translatedFormat('d M Y') }} @endif
            </p>
            @unless ($subscription->isUsableNow())
                <p class="mt-2 rounded-lg bg-amber-100 px-3 py-2 text-sm text-amber-900">Akses sekolah sedang terkunci karena langganan tidak aktif. Data Anda aman dan tidak terhapus. Pilih paket di bawah dan selesaikan pembayaran untuk membuka kembali.</p>
            @endunless
        </div>
    @endif

    @if (($usage ?? null))
        <section class="mt-4 rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">Pemakaian Paket {{ $usage['plan']->name }}</h2>
            <div class="mt-3 space-y-3 text-sm">
                <div>
                    <div class="flex justify-between"><span>Sekolah</span><strong>{{ $usage['schools'] }} / {{ $usage['max_schools'] }}</strong></div>
                    <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-teal-600" style="width: {{ $usage['max_schools'] > 0 ? min(100, round($usage['schools'] / $usage['max_schools'] * 100)) : 0 }}%"></div></div>
                </div>
                <div>
                    <div class="flex justify-between"><span>Siswa</span><strong>{{ number_format($usage['students']) }} / {{ number_format($usage['max_students']) }}</strong></div>
                    <div class="mt-1 h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-teal-600" style="width: {{ $usage['max_students'] > 0 ? min(100, round($usage['students'] / $usage['max_students'] * 100)) : 0 }}%"></div></div>
                </div>
            </div>
        </section>
    @endif

    <div class="mt-5 grid gap-4 md:grid-cols-3">
        @foreach ($plans as $plan)
            <form method="POST" action="{{ route('langganan.subscribe') }}" class="rounded-2xl bg-white p-6 shadow-sm {{ $subscription && (int) $subscription->plan_id === (int) $plan->id ? 'ring-2 ring-teal-600' : '' }}">
                @csrf
                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                <h2 class="text-lg font-black">{{ $plan->name }}</h2>
                <p class="mt-2 text-3xl font-black text-teal-800">Rp{{ number_format((float) $plan->price_monthly, 0, ',', '.') }}<span class="text-sm font-normal text-slate-500">/bulan</span></p>
                <p class="mt-1 text-sm text-slate-600">Maks. {{ $plan->max_schools }} sekolah · {{ number_format($plan->max_students) }} siswa</p>
                <ul class="mt-3 space-y-1 text-sm">@foreach (($plan->features ?? []) as $f)<li>✓ {{ $f }}</li>@endforeach</ul>
                <button class="mt-5 w-full rounded-xl bg-teal-700 px-4 py-2.5 font-bold text-white">Pilih Paket Ini</button>
            </form>
        @endforeach
    </div>
    <p class="mt-4 text-sm text-slate-500">Pembayaran langganan memakai VA/QRIS sandbox di demo ini. Di produksi, pembayaran diarahkan ke gateway yayasan dan diverifikasi lewat webhook.</p>
@endsection
