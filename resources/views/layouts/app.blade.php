<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name', 'SekolahKita') }} — SekolahKita</title>
    <meta name="theme-color" content="#115e59">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" type="image/svg+xml" href="/icon.svg">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
        }
    </script>
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased">
    <header class="sticky top-0 z-40 bg-teal-800 text-white shadow">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white font-black text-teal-800">SK</span>
                <span class="leading-tight">
                    <span class="block font-bold">SekolahKita</span>
                    <span class="block text-xs text-teal-100">Sistem sekolah yayasan</span>
                </span>
            </a>
            <nav class="hidden items-center gap-4 text-sm md:flex">
                @auth
                    @if (auth()->user()->role->isStaff())
                        <a class="hover:underline" href="/admin">Panel</a>
                        <a class="hover:underline" href="{{ route('staff.home') }}">Alat Staf</a>
                        <a class="hover:underline" href="{{ route('staff.presensi') }}">Presensi</a>
                        <a class="hover:underline" href="{{ route('staff.jadwal') }}">Jadwal</a>
                        @if (auth()->user()->hasRole(\App\Enums\Role::Treasurer, \App\Enums\Role::Principal, \App\Enums\Role::FoundationAdmin, \App\Enums\Role::SuperAdmin))
                            <a class="hover:underline" href="{{ route('staff.kasir') }}">Kasir SPP</a>
                        @endif
                    @else
                        <a class="hover:underline" href="{{ route('portal') }}">Portal Saya</a>
                    @endif
                    <a class="hover:underline" href="{{ route('profil.keamanan.setup') }}">Keamanan</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rounded-lg bg-teal-700 px-3 py-1.5 hover:bg-teal-600">Keluar</button>
                    </form>
                @else
                    <a class="hover:underline" href="{{ route('onboarding.create') }}">Daftar Sekolah</a>
                    <a class="rounded-lg bg-white px-3 py-1.5 font-semibold text-teal-800" href="{{ route('login') }}">Masuk</a>
                @endauth
            </nav>
            <nav class="flex items-center gap-2 text-sm md:hidden">
                @auth
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rounded-lg bg-teal-700 px-3 py-1.5">Keluar</button>
                    </form>
                @else
                    <a class="rounded-lg bg-white px-3 py-1.5 font-semibold text-teal-800" href="{{ route('login') }}">Masuk</a>
                @endauth
            </nav>
        </div>
        @auth
            <nav class="flex gap-4 overflow-x-auto whitespace-nowrap px-4 pb-2 text-sm md:hidden">
                @if (auth()->user()->role->isStaff())
                    <a href="/admin">Panel</a>
                    <a href="{{ route('staff.home') }}">Alat Staf</a>
                    <a href="{{ route('staff.presensi') }}">Presensi</a>
                    <a href="{{ route('staff.jadwal') }}">Jadwal</a>
                    @if (auth()->user()->hasRole(\App\Enums\Role::Treasurer, \App\Enums\Role::Principal, \App\Enums\Role::FoundationAdmin, \App\Enums\Role::SuperAdmin))
                        <a href="{{ route('staff.kasir') }}">Kasir</a>
                    @endif
                    <a href="{{ route('staff.import.form') }}">Impor</a>
                    <a href="{{ route('staff.export.center') }}">Ekspor</a>
                @else
                    <a href="{{ route('portal') }}">Beranda</a>
                    <a href="{{ route('portal.invoices') }}">Tagihan</a>
                    <a href="{{ route('portal.grades') }}">Nilai</a>
                    <a href="{{ route('portal.attendance') }}">Presensi Anak</a>
                @endif
            </nav>
        @endauth
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        @if (session('success'))
            <div class="mb-4 rounded-xl bg-emerald-100 px-4 py-3 text-emerald-900" role="status">{{ session('success') }}</div>
        @endif
        @if (session('warning'))
            <div class="mb-4 rounded-xl bg-amber-100 px-4 py-3 text-amber-900" role="alert">{{ session('warning') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-red-100 px-4 py-3 text-red-900">
                <p class="font-semibold">Ada yang perlu diperbaiki:</p>
                <ul class="mt-1 list-disc pl-5 text-sm">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer class="border-t bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-sm text-slate-600">
            <p>© {{ date('Y') }} SekolahKita. Data anak dilindungi sesuai UU PDP.</p>
            <p class="flex gap-4">
                <a class="hover:underline" href="{{ route('legal.privasi') }}">Kebijakan Privasi</a>
                <a class="hover:underline" href="{{ route('legal.syarat') }}">Syarat Layanan</a>
            </p>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
