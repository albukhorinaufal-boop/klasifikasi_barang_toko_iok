@extends('layouts.guest')

@section('title', 'Halaman Perlu Dimuat Ulang')

@section('content')
    <div class="text-center">
        <p class="text-3xl font-bold tabular-nums text-amber-700">419</p>
        <h1 class="mt-2 text-lg font-bold tracking-tight text-ink">Halaman Perlu Dimuat Ulang</h1>
        <p class="mt-1.5 text-sm text-ink-secondary">
            Halaman terlalu lama dibuka sehingga perlu dimuat ulang. Kembali ke halaman sebelumnya lalu simpan ulang data Anda.
        </p>
        <div class="mt-5 flex flex-col gap-2">
            <a
                href="{{ url()->previous() !== url()->current() ? url()->previous() : (auth()->check() ? route('dashboard') : route('login')) }}"
                class="inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
            >
                Kembali dan Muat Ulang
            </a>
        </div>
    </div>
@endsection
