<?php

use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::resource('penerimaan', ReceiptController::class)
        ->parameters(['penerimaan' => 'receipt'])
        ->names('receipts');
});
