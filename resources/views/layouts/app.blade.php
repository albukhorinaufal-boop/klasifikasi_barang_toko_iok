@php
    $navigationGroups = [
        [
            'heading' => null,
            'items' => [
                [
                    'label' => 'Dashboard',
                    'route' => 'dashboard',
                    'pattern' => 'dashboard',
                    'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                ],
                [
                    'label' => 'Data Barang',
                    'route' => 'products.index',
                    'pattern' => 'products.*',
                    'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z',
                ],
            ],
        ],
        [
            'heading' => 'Transaksi',
            'items' => [
                [
                    'label' => 'Penjualan',
                    'route' => 'sales.index',
                    'pattern' => 'sales.*',
                    'icon' => 'M9 14l2 2 4-4m-9 8h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
                [
                    'label' => 'Barang Masuk',
                    'route' => 'stock-entries.index',
                    'pattern' => 'stock-entries.*',
                    'icon' => 'M12 4v12m0 0l-4-4m4 4l4-4M4 18h16',
                ],
            ],
        ],
        [
            'heading' => 'Stok',
            'items' => [
                [
                    'label' => 'Pemantauan Stok',
                    'route' => 'stocks.index',
                    'pattern' => 'stocks.*',
                    'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
                ],
                [
                    'label' => 'Impor CSV',
                    'route' => 'imports.index',
                    'pattern' => 'imports.*',
                    'icon' => 'M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 12V4m0 0l-4 4m4-4l4 4',
                ],
            ],
        ],
    ];

    if (auth()->user()->isOwner()) {
        $navigationGroups[] = [
            'heading' => 'Ringkasan',
            'items' => [
                [
                    'label' => 'Kelompok Barang',
                    'route' => 'clustering.index',
                    'pattern' => 'clustering.*',
                    'icon' => 'M7 12a3 3 0 100-6 3 3 0 000 6zm10 6a3 3 0 100-6 3 3 0 000 6zm0-12a2 2 0 100-4 2 2 0 000 4zM7 20a2 2 0 100-4 2 2 0 000 4z',
                ],
                [
                    'label' => 'Laporan',
                    'route' => 'reports.index',
                    'pattern' => 'reports.*',
                    'icon' => 'M9 17v-6m4 6V7m4 10v-3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
                ],
            ],
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Toko Kelontong IOK</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-iok.webp') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <div class="min-h-screen lg:flex">
        <aside class="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:flex lg:w-64 lg:flex-col lg:border-r lg:border-line lg:bg-surface lg:shadow-card">
            <div class="flex h-16 items-center gap-3 border-b border-line px-5">
                <img
                    src="{{ asset('images/logo-iok.webp') }}"
                    alt="Logo Toko Kelontong IOK"
                    width="40"
                    height="40"
                    class="size-10 shrink-0 object-contain"
                >
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold tracking-tight text-ink">Toko Kelontong IOK</p>
                    <p class="truncate text-xs text-ink-muted">Sapuro, Pekalongan</p>
                </div>
            </div>

            <nav aria-label="Menu utama" class="flex-1 overflow-y-auto px-3 py-4">
                <div class="flex flex-col gap-5">
                    @foreach ($navigationGroups as $group)
                        <div>
                            @if ($group['heading'])
                                <p class="mb-1.5 px-3 text-xs font-semibold text-ink-muted">{{ $group['heading'] }}</p>
                            @endif
                            <ul class="flex flex-col gap-1">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $isActive = request()->routeIs($item['pattern']);
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ route($item['route']) }}"
                                            @if ($isActive) aria-current="page" @endif
                                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isActive ? 'border border-emerald-200 bg-brand-50 text-brand-800' : 'border border-transparent text-ink-secondary hover:bg-canvas hover:text-ink' }}"
                                        >
                                            <svg class="size-4.5 shrink-0 {{ $isActive ? 'text-brand-700' : 'text-ink-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                            </svg>
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </nav>

            <div class="border-t border-line bg-surface-subtle p-4">
                <div class="mb-3 min-w-0">
                    <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                    <p class="truncate text-xs text-ink-muted">{{ auth()->user()->role->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm font-medium text-ink-secondary transition hover:bg-canvas hover:text-ink"
                    >
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div data-drawer-backdrop class="fixed inset-0 z-40 hidden bg-ink/50 lg:hidden" aria-hidden="true"></div>

        <aside
            data-drawer
            aria-hidden="true"
            aria-label="Menu navigasi ponsel"
            class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col border-r border-line bg-surface shadow-xl transition-transform duration-200 ease-out lg:hidden"
        >
            <div class="flex h-16 items-center justify-between border-b border-line px-4">
                <div class="flex min-w-0 items-center gap-2.5">
                    <img
                        src="{{ asset('images/logo-iok.webp') }}"
                        alt="Logo Toko Kelontong IOK"
                        width="36"
                        height="36"
                        class="size-9 shrink-0 object-contain"
                    >
                    <p class="truncate text-sm font-bold text-ink">Toko Kelontong IOK</p>
                </div>
                <button
                    type="button"
                    data-drawer-close
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg text-ink-secondary hover:bg-canvas"
                    aria-label="Tutup menu"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4">
                <div class="flex flex-col gap-5">
                    @foreach ($navigationGroups as $group)
                        <div>
                            @if ($group['heading'])
                                <p class="mb-1.5 px-3 text-xs font-semibold text-ink-muted">{{ $group['heading'] }}</p>
                            @endif
                            <ul class="flex flex-col gap-1">
                                @foreach ($group['items'] as $item)
                                    @php
                                        $isActive = request()->routeIs($item['pattern']);
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ route($item['route']) }}"
                                            @if ($isActive) aria-current="page" @endif
                                            class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $isActive ? 'border border-emerald-200 bg-brand-50 text-brand-800' : 'border border-transparent text-ink-secondary hover:bg-canvas hover:text-ink' }}"
                                        >
                                            <svg class="size-4.5 shrink-0 {{ $isActive ? 'text-brand-700' : 'text-ink-muted' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                            </svg>
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            </nav>

            <div class="border-t border-line bg-surface-subtle p-4">
                <p class="truncate text-sm font-semibold text-ink">{{ auth()->user()->name }}</p>
                <p class="truncate text-xs font-medium text-brand-700">{{ auth()->user()->role->label() }}</p>
                <p class="mb-3 truncate text-xs text-ink-muted">{{ auth()->user()->email }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border border-line-strong bg-surface px-3 py-2 text-sm font-medium text-ink-secondary transition hover:bg-canvas hover:text-ink"
                    >
                        <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2h5a2 2 0 012 2v1" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <div class="flex min-h-screen min-w-0 flex-1 flex-col lg:pl-64">
            <header class="sticky top-0 z-20 flex h-15 items-center justify-between gap-2 border-b border-line bg-surface px-3 shadow-card sm:px-4 lg:hidden">
                <div class="flex min-w-0 items-center gap-2.5">
                    <button
                        type="button"
                        data-drawer-open
                        aria-expanded="false"
                        aria-label="Buka menu navigasi"
                        class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-line text-ink-secondary hover:bg-canvas"
                    >
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
                        <img
                            src="{{ asset('images/logo-iok.webp') }}"
                            alt="Logo Toko Kelontong IOK"
                            width="32"
                            height="32"
                            class="size-8 shrink-0 object-contain"
                        >
                        <span class="truncate text-sm font-bold tracking-tight text-ink">Toko Kelontong IOK</span>
                    </a>
                </div>
                <span class="hidden max-w-44 truncate text-xs font-medium text-ink-muted sm:inline">@yield('title', 'Dashboard')</span>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 px-4 pt-5 pb-24 sm:px-6 lg:px-8 lg:py-8">
                <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h1 class="text-xl font-bold tracking-tight text-ink sm:text-2xl">@yield('title', 'Dashboard')</h1>
                        @hasSection('subtitle')
                            <p class="mt-1 text-sm text-ink-secondary">@yield('subtitle')</p>
                        @endif
                    </div>
                    @hasSection('actions')
                        <div class="flex flex-wrap items-center gap-2">
                            @yield('actions')
                        </div>
                    @endif
                </div>

                <x-flash-message />
                @yield('content')
            </main>

            <nav aria-label="Navigasi cepat ponsel" class="fixed inset-x-0 bottom-0 z-20 grid grid-cols-4 border-t border-line bg-surface lg:hidden">
                <a
                    href="{{ route('dashboard') }}"
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('dashboard') ? 'text-brand-700' : 'text-ink-secondary' }}"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a
                    href="{{ route('sales.index') }}"
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('sales.*') ? 'text-brand-700' : 'text-ink-secondary' }}"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l2 2 4-4m-9 8h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Penjualan</span>
                </a>

                <a
                    href="{{ route('stocks.index') }}"
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('stocks.*') ? 'text-brand-700' : 'text-ink-secondary' }}"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                    <span>Stok</span>
                </a>

                <button
                    type="button"
                    data-drawer-open
                    aria-expanded="false"
                    class="flex min-h-14 flex-col items-center justify-center gap-0.5 text-xs font-medium text-ink-secondary"
                >
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <span>Menu</span>
                </button>
            </nav>
        </div>
    </div>
</body>
</html>
