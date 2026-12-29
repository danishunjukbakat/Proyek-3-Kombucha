<?php

use App\Http\Controllers\CogsReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('laporan')->group(function () {
    Route::get('/cogs', [CogsReportController::class, 'index'])->name('reports.cogs.index');
    Route::get('/cogs/ekspor/{format}', [CogsReportController::class, 'export'])
        ->whereIn('format', ['pdf', 'xlsx'])->name('reports.cogs.export');
});
