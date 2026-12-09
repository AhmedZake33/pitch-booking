<?php

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\OwnerStatsController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\PaymobWebhookController;
use App\Http\Controllers\Api\PitchController;
use Illuminate\Support\Facades\Route;

Route::get('/pitches', [PitchController::class, 'index'])->name('api.pitches.index');
Route::get('/pitches/{pitch}', [PitchController::class, 'show'])->name('api.pitches.show');
Route::get('/pitches/{pitch}/availability', AvailabilityController::class)->name('api.pitches.availability');

Route::post('/payments/webhook', PaymentWebhookController::class)->name('api.payments.webhook');
Route::post('/payments/paymob/webhook', PaymobWebhookController::class)->name('api.payments.paymob.webhook');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/bookings', [BookingController::class, 'index'])->name('api.bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('api.bookings.store');
    Route::get('/bookings/{booking:reference}', [BookingController::class, 'show'])->name('api.bookings.show');
    Route::delete('/bookings/{booking:reference}', [BookingController::class, 'destroy'])->name('api.bookings.destroy');
    Route::get('/owner/stats', OwnerStatsController::class)->name('api.owner.stats');
});
