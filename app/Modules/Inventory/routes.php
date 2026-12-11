<?php

use Illuminate\Support\Facades\Route;
use App\Modules\Inventory\Http\Controllers\InventoryController;

// Inventory team - Inventory & Stock

Route::middleware(['auth', 'admin'])->prefix('admin/inventory')->name('admin.inventory.')->group(function () {
    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::post('/{product}/restock', [InventoryController::class, 'restock'])->name('restock');
});
