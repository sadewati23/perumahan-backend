<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') — {{ config('app.name') }}</title>
    @include('partials.favicon')
    <meta name="theme-color" content="#fafafa">
    <meta name="description" content="@yield('description', 'Informasi data perumahan: lokasi, luasan lahan, jumlah unit, RTH, KDB/KDH, PSU, dan status perumahan.')">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=archivo-narrow:500,600,700|instrument-sans:400,500,600,700" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/publik.js'])
    @stack('head')
</head>
<body class="site-public flex min-h-screen flex-col bg-kertas font-sans text-slate-700 antialiased">
    {{-- Skip link untuk navigasi keyboard --}}
    <a href="#main"
       class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-brand-600 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
        Lewati ke konten utama
    </a>

    <header class="site-header sticky top-0 z-40 border-b border-garis bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:gap-4 lg:px-8">
            <a href="{{ route('publik.beranda') }}" class="flex min-w-0 items-center gap-3">
                 @if ($tanpaFoto ?? false)
                     <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-tinta text-sm font-bold text-white">DP</span>
                 @else
                     <x-logo />
                 @endif
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-[0.95rem] font-bold tracking-tight text-tinta">Sistem Data Perumahan</span>
                    <span class="block truncate text-xs text-slate-500">Portal informasi {{ config('peta.nama_wilayah') }}</span>
                </span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Menu utama">
                @php
                    $menu = [
                        ['label' => 'Beranda', 'route' => 'publik.beranda', 'active' => 'publik.beranda'],
                        ['label' => 'Data Perumahan', 'route' => 'publik.perumahan.index', 'active' => 'publik.perumahan.*'],
                        ['label' => 'Peta Sebaran', 'route' => 'publik.peta', 'active' => 'publik.peta'],
                        ['label' => 'Lapor', 'route' => 'lapor.create', 'active' => 'lapor.*'],
                        ['label' => 'Cek Status Laporan', 'route' => 'cek-laporan.index', 'active' => 'cek-laporan.*'],
                    ];
                @endphp

                @foreach ($menu as $item)
                    @php $aktif = request()->routeIs($item['active']); @endphp
                    <a href="{{ route($item['route']) }}"
                       @if ($aktif) aria-current="page" @endif
                       class="nav-animasi whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium transition {{ $aktif ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-kertas-tua hover:text-tinta' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <a href="{{ route('login') }}"
                 class="tombol-sekunder hidden shrink-0 border-brand-200 px-3 text-sm text-brand-800 sm:inline-flex">
                Masuk Petugas
            </a>
        </div>

        <nav class="no-scrollbar flex gap-1 overflow-x-auto border-t border-garis px-4 py-2 lg:hidden" aria-label="Menu utama">
            @foreach ($menu as $item)
                @php $aktif = request()->routeIs($item['active']); @endphp
                <a href="{{ route($item['route']) }}"
                   @if ($aktif) aria-current="page" @endif
                       class="nav-animasi whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium transition {{ $aktif ? 'bg-brand-50 text-brand-700' : 'text-slate-600' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </header>

    <main id="main" class="flex-1">
        @if (session('success'))
            <div class="mx-auto max-w-7xl px-4 pt-4 lg:px-8">
                <x-flash-message tone="success" auto-dismiss>
                    {{ session('success') }}
                </x-flash-message>
            </div>
        @endif

        @if (session('error'))
            <div class="mx-auto max-w-7xl px-4 pt-4 lg:px-8">
                <x-flash-message tone="error">
                    {{ session('error') }}
                </x-flash-message>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer mt-12 border-t border-garis bg-tinta text-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
            <div class="lg:col-span-2">
                <div class="flex items-center gap-3">
                     @if ($tanpaFoto ?? false)
                         <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-tinta text-xs font-bold text-white">DP</span>
                     @else
                         <x-logo ukuran="h-9 w-9" />
                     @endif
                    <span class="font-semibold text-tinta">{{ config('app.name') }}</span>
                </div>
                <p class="mt-3 max-w-md text-sm leading-6 text-blue-100">
                    Portal data perumahan {{ config('peta.nama_wilayah') }}: lokasi administratif, titik koordinat,
                    luas lahan, jumlah unit, RTH, KDB/KDH, lahan pemakaman, PSU, serta status subsidi, komersil, atau campuran.
                </p>
                <p class="mt-3 text-xs text-blue-200">
                    Sumber data: pendataan petugas di lapangan. Data diperbarui secara berkala.
                </p>
            </div>

            <div>
                <p class="text-sm font-semibold text-white">Jelajahi</p>
                <ul class="mt-3 space-y-2 text-sm text-blue-100">
                    <li><a href="{{ route('publik.perumahan.index') }}" class="hover:text-white hover:underline">Daftar Perumahan</a></li>
                    <li><a href="{{ route('publik.peta') }}" class="hover:text-white hover:underline">Peta Sebaran</a></li>
                    <li><a href="{{ route('lapor.create') }}" class="hover:text-white hover:underline">Lapor Kerusakan / Pengaduan</a></li>
                    <li><a href="{{ route('cek-laporan.index') }}" class="hover:text-white hover:underline">Cek Status Laporan</a></li>
                    <li><a href="{{ route('publik.peta.geojson') }}" target="_blank" rel="noopener" class="hover:text-white hover:underline">Unduh GeoJSON</a></li>
                </ul>
            </div>

            <div>
                <p class="text-sm font-semibold text-white">Untuk Petugas</p>
                <ul class="mt-3 space-y-2 text-sm text-blue-100">
                    <li><a href="{{ route('login') }}" class="hover:text-white hover:underline">Masuk Admin / Petugas</a></li>
                    <li class="text-blue-200">Pendataan dan pemutakhiran data dilakukan oleh petugas terverifikasi.</li>
                </ul>
            </div>
        </div>

        <div class="border-t border-white/15 px-4 py-4 text-center text-xs text-blue-200 lg:px-8">
            &copy; {{ date('Y') }} {{ config('app.name') }}.
        </div>
    </footer>

    {{-- Tombol kembali ke atas: muncul setelah halaman digulir (lihat publik/kembali-atas.js). --}}
    <button type="button" id="kembali-atas" aria-label="Kembali ke atas" title="Kembali ke atas"
            class="pointer-events-none fixed bottom-5 right-4 z-50 inline-flex h-11 w-11 items-center justify-center rounded-full bg-tinta/90 text-white opacity-0 shadow-pop ring-1 ring-white/20 backdrop-blur transition duration-300 hover:bg-tinta sm:bottom-6 sm:right-6">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 19V5m0 0-6 6m6-6 6 6"/>
        </svg>
    </button>

    @stack('scripts')
</body>
</html>
