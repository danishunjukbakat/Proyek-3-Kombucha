<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ProfileController;

Route::redirect('/', '/login');

// Guest
Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.process');

});

// Pengguna yang sudah login dan aktif
Route::middleware(['auth', 'active-user'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/profile/password', [ProfileController::class, 'editPassword'])
    ->name('profile.password.edit');

    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
    ->name('profile.password.update');

        // User Management
    Route::middleware('role:pemilik')->group(function () {

        Route::resource('users', UserController::class)
            ->only([
                'index',
                'create',
                'store',
                'edit',
                'update'
            ]);

    });
    
});


// Route sementara untuk pengujian lokal

if (app()->environment('local')) {

    Route::middleware(['auth', 'active-user'])->group(function () {

        Route::get('/test-pemilik', function () {
            return 'Akses Pemilik Berhasil';
        })->middleware('role:pemilik');

        Route::get('/test-persediaan', function () {
            return 'Akses Persediaan Berhasil';
        })->middleware('role:persediaan');

        Route::get('/test-produksi', function () {
            return 'Akses Produksi Berhasil';
        })->middleware('role:produksi');

        Route::get('/test-cogs', function () {
            return 'Akses Laporan COGS Berhasil';
        })->middleware('role:pemilik,produksi');

    });
}

