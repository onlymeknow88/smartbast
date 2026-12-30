<?php

use App\Http\Controllers\Admin\API\EInvoiceController;
use App\Http\Controllers\Admin\API\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\API\OrchartApprovalController;
use App\Http\Controllers\Admin\API\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\API\RolePermissionController as AdminRolePermissionController;
use App\Http\Controllers\Admin\API\SharePointMigrationController;
use App\Http\Controllers\Admin\API\UserController;
// ProjectVendorController (API) dipindah ke Modules\ProjectVendor\app\Http\Controllers\API
use App\Http\Controllers\Admin\SharePointConnectController;
use App\Http\Controllers\Admin\SharepointController;
use App\Http\Controllers\API\CurrencyController;
use App\Http\Controllers\API\DepartmentController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\ExportDocumentController;
use App\Http\Controllers\API\ProjectController;
use App\Http\Controllers\API\SendApprovalController;
use App\Http\Controllers\API\UpdateWfsController;
// ProjectVendorController (API) dipindah ke Modules\ProjectVendor\app\Http\Controllers\API
// use App\Http\Controllers\API\ProjectVendorController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Tymon\JWTAuth\Facades\JWTAuth;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::post('login', [AuthenticatedSessionController::class, 'store']);
Route::post('refresh', [AuthenticatedSessionController::class, 'refresh'])->middleware('jwt.auth');
Route::post('register', [AuthenticatedSessionController::class, 'register']);

Route::get('/get-bappwfs', [EInvoiceController::class, 'bappWfs']);

// /backup-database DIHAPUS: sebelumnya publik tanpa auth — memungkinkan siapa pun
// mengunduh dump database penuh + mengandung kredensial DB hardcoded di source.

Route::post('user-approval', [AuthenticatedSessionController::class, 'processApproval']);

// send-review-email dan upload-signed-document dipindah ke Modules\ProjectVendor\routes\api.php
// Route::post('/send-review-email', [ProjectVendorController::class, 'sendReviewEmail']);
// Route::post('upload-signed-document', [ProjectVendorController::class, 'uploadSignedDocument']);
// Azure AD login for users

Route::get('/sharepoint-view-paraf/{id}', [SharepointController::class, 'viewFileParaf']);
Route::get('/sharepoint-view-detail/{id}', [SharepointController::class, 'viewFile']);
Route::get('/sharepoint-download/{id}', [SharePointController::class, 'downloadFile']);

// OTP MFA Routes
Route::post('/verify-otp-mfa', [\App\Http\Controllers\Auth\OtpMfaController::class, 'verify']);
Route::post('/resend-otp-mfa', [\App\Http\Controllers\Auth\OtpMfaController::class, 'resend']);

Route::post('/verify-otp', [AuthenticatedSessionController::class, 'verifyOtp']);
Route::post('/resend-otp', [AuthenticatedSessionController::class, 'resendOtp']);

// Temporary test route - remove after debugging
// Route::post('/test-otp-generation', ...); // DIHAPUS: method tidak ada di controller + route test

// tesgetfile DIHAPUS: duplikat publik dari sharepoint-view (sudah ada versi jwt.auth)

Route::get('download-excel', [ExportDocumentController::class, 'downloadExcel']);
Route::post('exportdocument/overwritepdf', [ExportDocumentController::class, 'overwritePdf']);

Route::middleware(['jwt.auth'])->group(function () {
    Route::get('/kurs', [ProjectController::class, 'kurs']);
    Route::get('user', [AuthenticatedSessionController::class, 'me']);
    Route::post('logout', [AuthenticatedSessionController::class, 'logout']);
    Route::post('update-active', [AuthenticatedSessionController::class, 'updateActive']);
    Route::post('/parse-excel', [ProjectController::class, 'parseExcel']);
});

Route::get('/department', [AuthenticatedSessionController::class, 'department']);
Route::get('/company', [AuthenticatedSessionController::class, 'company']);
// update-department kini butuh JWT + hanya internal admin (cek di controller)
Route::post('/update-department', [AuthenticatedSessionController::class, 'updateDepartment'])
    ->middleware('jwt.auth');

Route::get('/kurs', [ProjectController::class, 'kurs']);
Route::post('/reset-password', [EInvoiceController::class, 'resetPassword']);

//  Route::get('einvoice/{id}', [EInvoiceController::class, 'resetPassword']);

Route::middleware(['jwt.auth'])->group(function () {

    Route::get('/sharepoint-view/{id}', [SharepointController::class, 'viewFile']);

    // Monitoring validasi procurement (dipakai tabel axios, pola sama
    // seperti /api/demo/transaction).
    Route::prefix('procurement')->group(function () {
        Route::get('projects', [\App\Http\Controllers\Procurement\ProcurementProjectController::class, 'monitoringData']);
    });

    Route::prefix('demo')->group(function () {

        // Route::prefix('admin')->group(function () {
        Route::controller(EInvoiceController::class)->group(function () {
            Route::get('einvoice', 'index');
            Route::post('einvoice/send-reset-email', [EInvoiceController::class, 'sendEmailReset']);
            Route::post('einvoice', 'store');
            Route::post('einvoice/{id}', 'update');
            Route::delete('einvoice/{id}/destroy', 'destroy');
        });
        Route::controller(UserController::class)->group(function () {
            Route::get('user', 'index');
            Route::post('user', 'store');
            Route::post('user/{id}', 'update');
            Route::get('user/check-username', 'checkUsername');
            Route::get('user/check-employee', 'checkEmployee');
            Route::patch('user/{id}/mfa', 'updateMfa');
            Route::delete('user/{id}/destroy', 'destroy');
        });

        // Admin Login Logs API routes
        Route::controller(\App\Http\Controllers\Admin\API\LoginLogController::class)->group(function () {
            Route::get('login-logs', 'index');
            Route::get('login-logs/export', 'export');
            Route::delete('login-logs/{id}', 'destroy');
        });

        // Role CRUD
        Route::controller(AdminRoleController::class)->group(function () {
            Route::get('role', 'index');
            Route::post('role', 'store');
            Route::post('role/{id}', 'update');
            Route::delete('role/{id}/destroy', 'destroy');
            Route::post('role/{id}/assign-user', 'assignUser');
        });

        // Menu CRUD
        Route::controller(AdminMenuController::class)->group(function () {
            Route::get('menu', 'index');
            Route::post('menu', 'store');
            Route::post('menu/{id}', 'update');
            Route::delete('menu/{id}/destroy', 'destroy');
        });

        // Role Permission matrix
        Route::controller(AdminRolePermissionController::class)->group(function () {
            Route::get('role-permission/matrix', 'matrix');
            Route::get('role-permission/{roleId}', 'index');
            Route::post('role-permission/{roleId}/bulk-update', 'bulkUpdate');
            Route::post('role-permission/{roleId}/toggle', 'toggle');
        });

        Route::post('office365/refresh', [\App\Http\Controllers\Admin\Office365SettingController::class, 'refreshToken']);

        // Route::controller(OrchartApprovalController::class)->group(function () {
        //     Route::get('orchart-approval', 'index');
        //     Route::post('orchart-approval', 'store');
        //     Route::post('orchart-approval/{id}', 'update');
        //     Route::delete('orchart-approval/{id}/destroy', 'destroy');
        // });
        // });

        Route::controller(DashboardController::class)->group(function () {
            Route::get('dashboard', 'index');
            Route::get('status-list', 'statusIndex');
        });
        Route::controller(CurrencyController::class)->group(function () {
            Route::get('currency', 'index');

            Route::post('currency', 'store');
            Route::post('currency/{id}', 'update');
            Route::delete('currency/{id}/destroy', 'destroy');
        });

        Route::controller(DepartmentController::class)->group(function () {
            Route::get('department', 'index');
            Route::post('department', 'store');
            Route::get('department/{id}', 'show');
            Route::post('department/{id}', 'update');
            Route::delete('department/{id}/destroy', 'destroy');
        });

        // Dropdown "Alur Approval" di form Project (diambil via axios, bukan Inertia props).
        Route::controller(\App\Http\Controllers\API\ApprovalFlowController::class)->group(function () {
            Route::get('approval-flows', 'index');
            Route::post('approval-flows/preview', 'preview');
        });

        Route::controller(ProjectController::class)->group(function () {
            Route::get('transaction', 'index');

            Route::get('transaction/print-pdf/{id}', 'printPDF');
            Route::post('transaction', 'store');
            Route::post('transaction/{id}', 'update');
            // Req 4 (alur manual): validasi procurement dipicu eksplisit dari form.
            Route::post('transaction/{id}/submit-procurement-check', 'submitProcurementCheck');
            Route::get('transaction/{id}/procurement-status', 'procurementStatus');
            Route::delete('transaction/{id}/destroy', 'destroy');
            Route::post('transaction/worksheet-project/delete-all', 'bulkDelete');
            Route::post('transaction/{id}/worksheet-project', 'worksheetIndex');
            Route::delete('transaction/{id}/worksheet-project/destroy', 'worksheetDestroy');
            Route::delete('transaction/{id}/projectpo/destroy', 'projectPosDestroy');

            // Approval Tracking Routes for Project Detail Modal
            Route::get('transaction/{id}/approval-tracking', 'getProjectApprovalTracking');
            Route::get('approval-statistics', 'getAdminApprovalStatistics');

            // Update Checker Email for Fully Approved Berita Acara (Super Admin only)
            Route::post('transaction/berita-acara-app/{baAppId}/update-checker', 'updateCheckerEmail');
            Route::post('transaction/berita-acara/{baId}/regenerate-pdf', 'regenerateFullApprovePdf');

        });
    });
    Route::prefix('vendor')->group(function () {

        Route::controller(ExportDocumentController::class)->group(function () {
            Route::get('export-pdf/{id}', 'exportPDF');
            Route::get('print-pdf/{id}', 'printPDF');
        });
        Route::controller(DashboardController::class)->group(function () {
            Route::get('dashboard', 'index');
            Route::get('dashboard-vendor', 'indexVendor');
        });

        // transaction-vendor routes dipindah ke Modules\ProjectVendor\routes\api.php
    });

    Route::prefix('admin')->group(function () {
        Route::controller(OrchartApprovalController::class)->group(function () {
            Route::get('orchart-approval/export', 'export');
            Route::post('orchart-approval/import', 'import');
            Route::get('orchart-approval', 'index');
            Route::post('orchart-approval', 'store');
            Route::post('orchart-approval/{id}', 'update');
            Route::delete('orchart-approval/{id}/destroy', 'destroy');
        });

        Route::post('office365/refresh', [\App\Http\Controllers\Admin\Office365SettingController::class, 'refreshToken']);
    });
});

Route::post('/send-reviewer', [SendApprovalController::class, 'sendReviewer'])
    ->middleware('jwt.auth');

Route::get('/oauth2/redirect', [SharePointConnectController::class, 'connect']);
Route::get('/oauth2/callback', [SharePointConnectController::class, 'callback']);

// Route publik consent SharePoint (tanpa prefix admin, tanpa JWT) —
// untuk consent/login Microsoft via API/curl.
Route::prefix('sharepoint')->group(function () {
    Route::get('/connect', [SharePointConnectController::class, 'connect']);
    Route::get('/status', [SharePointConnectController::class, 'status']);
});
Route::get('/sharepoint/callback', [SharePointConnectController::class, 'callback']);

Route::post('/send-approval', [SendApprovalController::class, 'sendApproval']);
Route::post('/send-reject-approval', [SendApprovalController::class, 'sendRejectApproval']);
// Route::get('/send-file-merge',[ProjectVendorController::class,'sendFileMerge']);
Route::post('/resend-approval', [SendApprovalController::class, 'resendApproval'])->middleware('jwt.auth');
Route::post('/updateWf', [UpdateWfsController::class, 'updateWfs']);
Route::post('/updatewf', [UpdateWfsController::class, 'updateWfs']);
// Alias lama (dengan 's'): pertahankan untuk callback yang sudah terlanjur dikirim.
Route::post('/updateWfs', [UpdateWfsController::class, 'updateWfs']);
Route::post('/updatewfs', [UpdateWfsController::class, 'updateWfs']);

// tes-email DIHAPUS: endpoint debug publik yang memicu pengiriman email

Route::get('/validate-token', function () {
    try {
        $user = JWTAuth::parseToken()->authenticate();

        // Load roles with their permissions and menus
        $user->load(['roles.permissions.menu']);

        // Build flat permission map: menu_name => { can_view, can_create, ... }
        $permissions = [];
        $isSystemAdmin = false;

        foreach ($user->roles as $role) {
            if ($role->slug === 'system-admin') {
                $isSystemAdmin = true;
            }
            foreach ($role->permissions as $perm) {
                $menuName = $perm->menu->name ?? null;
                if (! $menuName) {
                    continue;
                }
                if (! isset($permissions[$menuName])) {
                    $permissions[$menuName] = [
                        'can_view' => false,
                        'can_create' => false,
                        'can_edit' => false,
                        'can_delete' => false,
                        'can_approval' => false,
                    ];
                }
                // OR logic: if any role grants permission, it's granted
                $permissions[$menuName]['can_view'] = $permissions[$menuName]['can_view'] || $perm->can_view;
                $permissions[$menuName]['can_create'] = $permissions[$menuName]['can_create'] || $perm->can_create;
                $permissions[$menuName]['can_edit'] = $permissions[$menuName]['can_edit'] || $perm->can_edit;
                $permissions[$menuName]['can_delete'] = $permissions[$menuName]['can_delete'] || $perm->can_delete;
                $permissions[$menuName]['can_approval'] = $permissions[$menuName]['can_approval'] || $perm->can_approval;
            }
        }

        return response()->json([
            'message' => 'Token is valid',
            'is_active' => (bool) $user->is_active,
            'roles' => $user->roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name, 'slug' => $r->slug]),
            'is_system_admin' => $isSystemAdmin,
            'permissions' => $permissions,
        ], 200);
    } catch (\Exception $e) {
        return response()->json(['error' => 'Invalid token'], 401);
    }
})->middleware(['jwt.auth'])->name('validate-token');

Route::prefix('sharepoint')->middleware('jwt.auth')->group(function () {
    // Migration routes
    Route::get('/migrate-all', [SharePointMigrationController::class, 'migrateAllAttachments']);
    Route::post('/migrate-all', [SharePointMigrationController::class, 'migrateAllAttachments']);
    Route::post('/migrate-batch', [SharePointMigrationController::class, 'migrateBatchAttachments']);

    // Progress monitoring
    Route::get('/migration-progress', [SharePointMigrationController::class, 'getMigrationProgress']);

    // Post-migration operations
    Route::post('/update-urls', [SharePointMigrationController::class, 'updateAttachmentUrls']);
    Route::get('/verify-migration', [SharePointMigrationController::class, 'verifyMigration']);

    // File operations
    Route::get('/download/{id}', [SharePointMigrationController::class, 'downloadFile']);
});

// Approval Tracking API Routes
Route::prefix('approval-tracking')->middleware('jwt.auth')->group(function () {
    // Submit BeritaAcara for approval
    Route::post('/submit/{beritaAcara}', [App\Http\Controllers\Api\ApprovalTrackingController::class, 'submitForApproval'])
        ->name('approval-tracking.submit');

    // Get approval metrics for specific BaApp
    Route::get('/metrics/{baApp}', [App\Http\Controllers\Api\ApprovalTrackingController::class, 'getApprovalMetrics'])
        ->name('approval-tracking.metrics');

    // Get approval timeline for specific BaApp
    Route::get('/timeline/{baApp}', [App\Http\Controllers\Api\ApprovalTrackingController::class, 'getApprovalTimeline'])
        ->name('approval-tracking.timeline');

    // Force recalculate approval metrics
    Route::post('/recalculate/{baApp}', [App\Http\Controllers\Api\ApprovalTrackingController::class, 'recalculateMetrics'])
        ->name('approval-tracking.recalculate');

    // Get approval statistics for dashboard
    Route::get('/statistics', [App\Http\Controllers\Api\ApprovalTrackingController::class, 'getApprovalStatistics'])
        ->name('approval-tracking.statistics');
});
