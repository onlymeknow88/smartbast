<?php

use Illuminate\Support\Facades\Route;
use Modules\ProjectVendor\Http\Controllers\ProjectVendorController;

/*
|--------------------------------------------------------------------------
| Web Routes - Module ProjectVendor
|--------------------------------------------------------------------------
*/

// Transaction vendor - same pattern as demo routes: no web middleware,
// auth is handled via JWT in HandleInertiaRequests + frontend ProtectedRoute.
// Projects are filtered by authenticated vendor if token present.
Route::prefix('vendor')->group(function () {
    Route::controller(ProjectVendorController::class)->group(function () {
        Route::get('transaction-vendor', 'Index')->name('vendor.transaction-vendor.index');
        // Alias for old URL
        Route::get('transaction', 'Index')->name('vendor.transaction.index');
    });
});

// Public routes (tanpa auth) - detail dokumen via link email
Route::get('/detail-bast/{id}/{key}', [ProjectVendorController::class, 'detailProjectVendor']);
Route::get('/detail-bast-check/{id}/{key}', [ProjectVendorController::class, 'detailProjectVendorCheck']);
Route::get('/dokumen-paraf', [ProjectVendorController::class, 'viewDokumenParaf'])->name('dokumen.paraf');
