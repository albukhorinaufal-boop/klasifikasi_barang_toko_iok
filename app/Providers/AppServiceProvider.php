<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        Paginator::defaultView('vendor.pagination.tailwind');
        Paginator::defaultSimpleView('vendor.pagination.tailwind');

        RateLimiter::for('login', function (Request $request): Limit {
            $key = Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            );

            return Limit::perMinute(5)->by($key)->response(function (Request $request): RedirectResponse {
                return redirect()
                    ->route('login')
                    ->withInput($request->only('email', 'remember'))
                    ->withErrors([
                        'email' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 1 menit.',
                    ]);
            });
        });
    }
}
