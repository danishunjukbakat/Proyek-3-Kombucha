<?php

use App\Http\Controllers\StockController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/stok', [StockController::class, 'index'])->name('stock.index');
    Route::get('/stok/{item}', [StockController::class, 'show'])->name('stock.show');
});
