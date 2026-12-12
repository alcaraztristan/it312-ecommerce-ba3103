<?php

use App\Modules\Payments\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;
use App\Modules\Payments\Http\Controllers\PaymentReturnController;
// Payments team - Payments

Route::post('/payments/webhook', WebhookController::class)->name('payments.webhook');

Route::middleware('auth')->group(function () {
    Route::get('/payments/success', PaymentReturnController::class)
        ->name('payments.success');

    Route::get('/payments/failed', PaymentReturnController::class)
        ->name('payments.failed');
});