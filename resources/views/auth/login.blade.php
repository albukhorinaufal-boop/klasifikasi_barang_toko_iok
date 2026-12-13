@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h1 class="text-xl font-bold tracking-tight text-ink">Masuk ke Sistem</h1>
    <p class="mt-1 text-sm text-ink-secondary">Masukkan email dan kata sandi akun Anda untuk mengelola toko.</p>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-sm text-rose-900">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-5 flex flex-col gap-4" novalidate>
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-ink">Email</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@contoh.com"
                class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('email') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted transition focus:border-brand-700"
            >
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password" class="block text-sm font-medium text-ink">Kata Sandi</label>
                <button
                    type="button"
                    data-password-toggle="password"
                    aria-pressed="false"
                    class="text-xs font-semibold text-brand-700 hover:text-brand-800"
                >
                    Tampilkan
                </button>
            </div>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                class="mt-1.5 block min-h-11 w-full rounded-lg border {{ $errors->has('password') ? 'border-rose-500 bg-rose-50/30' : 'border-line-strong bg-surface' }} px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted transition focus:border-brand-700"
            >
        </div>

        <label for="remember" class="flex min-h-10 cursor-pointer items-center gap-2.5 text-sm text-ink-secondary select-none">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                value="1"
                @checked(old('remember'))
                class="size-4 rounded border-line-strong text-brand-700 accent-brand-700"
            >
            <span>Tetap masuk di perangkat ini</span>
        </label>

        <button
            type="submit"
            class="mt-1 inline-flex min-h-11 w-full items-center justify-center rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white shadow-card transition hover:bg-brand-800"
        >
            Masuk
        </button>
    </form>
@endsection
