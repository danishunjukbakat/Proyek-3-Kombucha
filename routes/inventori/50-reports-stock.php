<?php

use App\Http\Controllers\StockReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('laporan')->group(function () {
    Route::get('/stok-mutasi', [StockReportController::class, 'index'])->name('reports.stock.index');
    Route::get('/stok-mutasi/ekspor/{format}', [StockReportController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx'])
        ->name('reports.stock.export');
});
