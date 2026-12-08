<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Owner;
use App\Http\Controllers\PitchController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PitchController::class, 'index'])->name('home');
Route::get('/pitches/{pitch}', [PitchController::class, 'show'])->name('pitches.show');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::delete('/bookings/{booking:reference}', [BookingController::class, 'destroy'])->name('bookings.cancel');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::middleware('role:pitch_owner,admin')->prefix('owner')->name('owner.')->group(function (): void {
        Route::get('/dashboard', Owner\DashboardController::class)->name('dashboard');
        Route::get('/stats', Owner\StatsController::class)->name('stats');
        Route::get('/pitches/create', [Owner\PitchController::class, 'create'])->name('pitches.create');
        Route::post('/pitches', [Owner\PitchController::class, 'store'])->name('pitches.store');
    });
});

require __DIR__.'/auth.php';
