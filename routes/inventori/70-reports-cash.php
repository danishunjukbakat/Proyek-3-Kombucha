<?php

use App\Http\Controllers\CashReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('laporan')->group(function () {
    Route::get('/rekap-kas', [CashReportController::class, 'index'])->name('reports.cash.index');
    Route::get('/rekap-kas/ekspor/{format}', [CashReportController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx'])->name('reports.cash.export');
});
