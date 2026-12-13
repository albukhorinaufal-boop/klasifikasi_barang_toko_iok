<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ClusteringController;
use App\Http\Controllers\CsvImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockEntryController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    return Auth::check()
        ? to_route('dashboard')
        : to_route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('products', ProductController::class)->except(['show', 'destroy']);
    Route::patch('/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])
        ->name('products.toggle-active');

    Route::get('/stock-entries', [StockEntryController::class, 'index'])->name('stock-entries.index');
    Route::post('/stock-entries', [StockEntryController::class, 'store'])->name('stock-entries.store');

    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
    Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
    Route::get('/sales/{sale}', [SaleController::class, 'show'])->name('sales.show');
    Route::post('/sales/{sale}/cancel', [SaleController::class, 'cancel'])->name('sales.cancel');

    Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');
    Route::get('/stocks/{product}/card', [StockController::class, 'card'])->name('stocks.card');

    Route::get('/imports', [CsvImportController::class, 'index'])->name('imports.index');
    Route::post('/imports/preview', [CsvImportController::class, 'preview'])->name('imports.preview');
    Route::post('/imports/commit', [CsvImportController::class, 'commit'])->name('imports.commit');
    Route::post('/imports/cancel', [CsvImportController::class, 'cancel'])->name('imports.cancel');
    Route::get('/imports/template/{type}', [CsvImportController::class, 'template'])->name('imports.template');

    Route::middleware('role:owner')->group(function (): void {
        Route::get('/clustering', [ClusteringController::class, 'index'])->name('clustering.index');
        Route::get('/clustering/check-period', [ClusteringController::class, 'checkPeriod'])->name('clustering.check-period');
        Route::post('/clustering/run', [ClusteringController::class, 'store'])->name('clustering.run');
        Route::patch('/clustering/results/{clusteringResult}/validate', [ClusteringController::class, 'validateResult'])
            ->name('clustering.results.validate');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    });
});
