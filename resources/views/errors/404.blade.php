@extends('layouts.guest')

@section('title', 'Halaman Tidak Ditemukan')

@section('content')
    <div class="text-center">
        <p class="text-3xl font-bold tabular-nums text-brand-700">404</p>
        <h1 class="mt-2 text-lg font-bold tracking-tight text-ink">Halaman Tidak Ditemukan</h1>
        <p class="mt-1.5 text-sm text-ink-secondary">
            Halaman yang Anda cari tidak tersedia atau alamatnya sudah berubah.
        </p>
        <div class="mt-5">
            <a
                href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
            >
                {{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Halaman Masuk' }}
            </a>
        </div>
    </div>
@endsection
