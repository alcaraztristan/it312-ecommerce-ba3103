<?php

use App\Modules\Shipping\Http\Controllers\AdminShipmentController;
use App\Modules\Shipping\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

// Shipping team - Shipping & Tracking

Route::middleware('auth')
    ->get('/orders/{order}/tracking', [TrackingController::class, 'show'])
    ->name('shipping.tracking');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Stretch: Route::resource('shipping-rates', AdminShippingRateController::class)->except('show');
    Route::get('/shipments', [AdminShipmentController::class, 'index'])->name('shipments.index');
    Route::post('/shipments/{shipment}/ship', [AdminShipmentController::class, 'ship'])->name('shipments.ship');
});
