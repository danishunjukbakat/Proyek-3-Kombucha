<?php
use Illuminate\Support\Facades\Route;

$files = glob(__DIR__ . '/inventori/*.php') ?: [];
sort($files);

Route::middleware('active-user')->group(function () use ($files) {
    foreach ($files as $file) {
        require $file;
    }
});