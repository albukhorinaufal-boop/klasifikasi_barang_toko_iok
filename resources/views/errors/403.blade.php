@extends('layouts.guest')

@section('title', 'Akses Ditolak')

@section('content')
    <div class="text-center">
        <p class="text-3xl font-bold tabular-nums text-brand-700">403</p>
        <h1 class="mt-2 text-lg font-bold tracking-tight text-ink">Akses Ditolak</h1>
        <p class="mt-1.5 text-sm text-ink-secondary">
            Halaman ini hanya dapat diakses oleh Pemilik Toko.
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
