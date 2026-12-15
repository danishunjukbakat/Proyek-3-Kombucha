<?php

use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::resource('items', ItemController::class)->except('show');
    Route::patch('items/{item}/deactivate', [ItemController::class, 'deactivate'])->name('items.deactivate');
    Route::patch('items/{item}/activate', [ItemController::class, 'activate'])->name('items.activate');
});
