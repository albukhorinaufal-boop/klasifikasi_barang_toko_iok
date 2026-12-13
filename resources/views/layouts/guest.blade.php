<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — Toko Kelontong IOK</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-iok.webp') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <main class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="mb-6 flex flex-col items-center gap-2.5 text-center">
                <img
                    src="{{ asset('images/logo-iok.webp') }}"
                    alt="Logo Toko Kelontong IOK"
                    width="72"
                    height="72"
                    class="size-18 shrink-0 object-contain"
                >
                <div>
                    <p class="text-base font-bold tracking-tight text-ink">Toko Kelontong IOK</p>
                    <p class="text-xs text-ink-muted">Catatan Stok &amp; Kelompok Barang</p>
                </div>
            </div>

            <div class="rounded-xl border border-line bg-surface p-6 shadow-card sm:p-7">
                <x-flash-message />
                @yield('content')
            </div>

            <p class="mt-6 text-center text-xs text-ink-muted">
                Sapuro, Kota Pekalongan · Akses khusus pemilik &amp; admin toko
            </p>
        </div>
    </main>
</body>
</html>
