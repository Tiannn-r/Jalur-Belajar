<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Tahap 2 (Frontend dengan Data Tiruan): sementara memuat routes/mock.php.
// Pada Tahap 4 (Integrasi FE ke BE), file ini akan beralih ke routes/app.php.
require __DIR__.'/mock.php';

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
