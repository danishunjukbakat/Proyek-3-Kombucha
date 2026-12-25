<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::resource('produk', ProductController::class)
        ->except('show')
        ->parameters(['produk' => 'product'])
        ->names('products');
    Route::patch('produk/{product}/deactivate', [ProductController::class, 'deactivate'])->name('products.deactivate');
    Route::patch('produk/{product}/activate', [ProductController::class, 'activate'])->name('products.activate');
});
