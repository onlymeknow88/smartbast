<?php

use Illuminate\Support\Facades\Route;
use Modules\ProjectVendor\Http\Controllers\API\ProjectVendorController;

/*
|--------------------------------------------------------------------------
| API Routes - Module ProjectVendor
|--------------------------------------------------------------------------
*/

// Public routes (tanpa JWT) - dipanggil dari external (email link, webhook).
// Dibatasi throttle + validasi ketat di controller karena tanpa auth.
Route::post('/send-review-email', [ProjectVendorController::class, 'sendReviewEmail'])
    ->middleware('throttle:6,1');
Route::post('upload-signed-document', [ProjectVendorController::class, 'uploadSignedDocument'])
    ->middleware('throttle:10,1');

// Protected routes dengan jwt.auth
Route::middleware(['jwt.auth'])->group(function () {
    Route::prefix('vendor')->group(function () {
        Route::controller(ProjectVendorController::class)->group(function () {
            Route::get('projects', 'listProjects');
            // Peleton literal harus didaftarkan SEBELUM route {id} agar tidak tertimpa update().
            Route::post('transaction-vendor/upload-signed-bapp-bast', 'uploadSignedBappBast');
            Route::post('transaction-vendor/upload-file-support', 'uploadFileSupport');
            Route::post('transaction-vendor/upload-file-guarantee', 'uploadFileGuarantee');
            Route::get('transaction-vendor/print-pdf/{id}', 'printPDF');
            Route::get('transaction-vendor/send-file-merge', 'sendFileMerge');
            Route::post('transaction-vendor/upload-file', 'uploadFile');
            Route::get('transaction-vendor', 'index');
            Route::get('transaction-vendor/{id}/show-project', 'showProject');
            Route::post('transaction-vendor', 'store');
            Route::post('transaction-vendor/{id}', 'update');
            Route::delete('transaction-vendor/{id}/destroy', 'destroy');

            Route::get('transaction-vendor/{id}/term-sheet', 'worksheetIndex');

            // Approval Tracking Routes
            Route::get('transaction-vendor/{id}/approval-tracking', 'getApprovalTracking');
            Route::get('transaction-vendor/{id}/approval-timeline', 'getApprovalTimeline');
            Route::post('transaction-vendor/{id}/recalculate-metrics', 'recalculateApprovalMetrics');
            Route::get('approval-statistics', 'getApprovalStatistics');

            Route::delete('transaction-vendor/delete-file/{id}', 'deleteFile');
            Route::delete('transaction-vendor/{id}/worksheetba/destroy', 'deleteWorksheetBa');
            Route::delete('transaction-vendor/{id}/delete-worksheetba', 'deleteWorksheetBaByProjectId');

            // Draft BAPP/BAST otomatis: generate -> print -> TTD basah -> upload mandatory.
            Route::get('transaction-vendor/{id}/generate-draft', 'generateDraft');
            Route::get('transaction-vendor/{id}/draft-status', 'draftStatus');
        });
    });
});
