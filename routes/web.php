<?php

use App\Http\Controllers\ConsoleController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/share/{shareToken}', [ConsoleController::class, 'share'])->name('console.share');

Route::middleware('auth')->group(function () {
    Route::get('/', [ConsoleController::class, 'index'])->name('console.index');
    Route::post('/execute', [ConsoleController::class, 'execute'])
        ->middleware('throttle:30,1')
        ->name('console.execute');
    Route::get('/history', [ConsoleController::class, 'history'])->name('console.history');
    Route::get('/history/{executionHistory}', [ConsoleController::class, 'show'])->name('console.show');

    Route::redirect('/dashboard', '/')->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
