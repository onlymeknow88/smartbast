<?php

use Inertia\Inertia;
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\JwtMiddleware;
use Illuminate\Foundation\Application;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\RolePermissionController;
// ProjectVendorController dipindah ke Modules\ProjectVendor
use App\Http\Controllers\Admin\EInvoiceController;
use App\Http\Controllers\API\ExportDocumentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CustomApproval\SetupController;
use App\Http\Controllers\CustomApproval\MonitoringController;
use App\Http\Controllers\CustomApproval\PublicApprovalController;
use App\Http\Controllers\Procurement\ProcurementProjectController;

Route::get('/', function () {
    // return Inertia::render('Welcome', [
    //     'canLogin' => Route::has('login'),
    //     'canRegister' => Route::has('register'),
    //     'laravelVersion' => Application::VERSION,
    //     'phpVersion' => PHP_VERSION,
    // ]);

    return Inertia::render('Auth/Login');
});

// Route::get('/register',[AuthenticatedSessionController::class, 'register']);


Route::get('activasi-email-demo', [AuthenticatedSessionController::class, 'showActivationForm']);

Route::get('/email-review-dokumen', function(){
    return view('email.review_dokumen_message');
});

Route::get('/reset-password', [EInvoiceController::class, 'showResetForm']);

Route::get('/verification-otp-login', [AuthenticatedSessionController::class, 'viewLoginVerification'])->name('veritication.otp.login');

Route::get('/verification-otp-email', [AuthenticatedSessionController::class, 'viewEmailVerification']);

Route::get('/auth/azure/logout', [AuthenticatedSessionController::class, 'redirectToAzureLogout']);
Route::get('/auth/azure/callback', [AuthenticatedSessionController::class, 'handleAzureCallback']);
Route::get('/auth/azure/callback-success', [AuthenticatedSessionController::class, 'handleAzureCallbackSuccess']);
Route::get('/auth/azure', [AuthenticatedSessionController::class, 'redirectToAzure']);

// SharePoint connect — PUBLIC tanpa login aplikasi (untuk consent/login Microsoft).
// Buka di browser: /sharepoint/connect → pilih akun admin → consent → selesai.
Route::get('/sharepoint/connect', [\App\Http\Controllers\Admin\SharePointConnectController::class, 'connect'])->name('sharepoint.connect');
Route::get('/sharepoint/status', [\App\Http\Controllers\Admin\SharePointConnectController::class, 'status'])->name('sharepoint.status');

// Office 365 Login & Token Callback (alur amc.apps seperti di proposal-api)
Route::get('/getcode', [\App\Http\Controllers\Office365Controller::class, 'getcode'])->name('office365.getcode');
Route::get('/office365', [\App\Http\Controllers\Office365Controller::class, 'index'])->name('office365.callback');

// OTP verification route
Route::get('/auth/otp-verification', function () {
    return Inertia::render('Auth/OtpVerification');
});
// Route::get('/dashboard', function () {
//     return Inertia::render('Dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');



Route::prefix('demo')->group(function (){
    Route::controller(ProjectController::class)->group(function(){
        Route::get('transaction', 'index')->name('demo.transaction.index');
    });

    // Route::prefix('admin')->group(function () {
        Route::controller(EInvoiceController::class)->group(function () {
            Route::get('einvoice', 'index')->name('demo.einvoice.index');
        });
    // });
    Route::get('/dashboard', [DashboardController::class, 'indexAmi'])->name('demo.dashboard.index');

    Route::controller(CurrencyController::class)->group(function(){
        Route::get('currency', 'index')->name('demo.currency.index');
    });
    Route::controller(DepartmentController::class)->group(function(){
        Route::get('department', 'index')->name('demo.department.index');
    });
    Route::controller(UserController::class)->group(function(){
        Route::get('user-management', 'index')->name('demo.user-management.index');
    });
    Route::get('login-logs', function () {
        return Inertia::render('Admin/LoginLogs/Index');
    })->name('demo.login-logs.index');

    // Role, Menu, RolePermission, Office 365 pages
    Route::get('roles', [RoleController::class, 'index'])->name('demo.roles.index');
    Route::get('menus', [MenuController::class, 'index'])->name('demo.menus.index');
    Route::get('role-permissions', [RolePermissionController::class, 'index'])->name('demo.role-permissions.index');
    Route::get('office365', [\App\Http\Controllers\Admin\Office365SettingController::class, 'index'])->name('demo.office365.index');
});

Route::prefix('vendor')->group(function (){
    // ProjectVendor routes dipindah ke Modules\ProjectVendor\routes\web.php
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('vendor.dashboard.index');
});

Route::get('/404', function () {
    return inertia('404', [
        'message' => request()->input('message')
    ]);
});

// Route::fallback(function () {
//     return Inertia::render('404', [
//         'message' => 'The page you are looking for does not exist.'
//     ]);
// });

Route::get('/offline', function () {
    return Inertia::render('Offline');
});

Route::get('/check-bast/{id}/{key}',[ExportDocumentController::class, 'checkCertificate']);
// detail-bast, detail-bast-check, dokumen-paraf dipindah ke Modules\ProjectVendor\routes\web.php
Route::get('/check-reminder',[ProjectController::class, 'checkReminder']);

Route::get('/pdf-tes/{id}',[ExportDocumentController::class, 'tesPDF']);
Route::get('/pdf-sign',[ExportDocumentController::class, 'tesPDFSign']);



/*
|--------------------------------------------------------------------------
| Alur Approval Kustom (Approval Page Public)
|--------------------------------------------------------------------------
|
| Terpisah dari modul ProjectVendor dan dari alur Power Automate existing.
| Hanya aktif bila config('custom_approval.enabled') = true DAN
| projects.project_filter = 'Other'. Controller melakukan abort(404) bila flag
| mati, jadi flipping flag = rollback instan tanpa ubah route.
|
*/

// --- Internal (role demo): setup reviewer manual ---
// TANPA middleware 'auth' (session): aplikasi ini memakai JWT di localStorage,
// token dikirim tiap request Inertia via router.on('before') di app.jsx.
// Guard login + role tetap ditegakkan di controller (assertInternalUser)
// dan di frontend (ProtectedRoute). Pola sama seperti route /demo/* existing.
//
// PENTING: grup ini HARUS di atas route /custom-approval/{token} di bawah.
// Laravel mencocokkan route berdasarkan urutan daftar; kalau {token} duluan,
// path literal seperti /setup /monitoring /suggestions akan dimakan sebagai
// token dan tidak pernah sampai ke controller yang benar.
Route::middleware(['web'])->prefix('custom-approval')->group(function () {
    Route::get('/setup', [SetupController::class, 'index'])->name('custom-approval.setup.index');
    Route::get('/setup/{id}', [SetupController::class, 'show'])->name('custom-approval.setup.show');
    Route::post('/setup/{id}', [SetupController::class, 'store'])->name('custom-approval.setup.store');
    Route::post('/setup/{id}/resend', [SetupController::class, 'resend'])->name('custom-approval.setup.resend');
    Route::get('/suggestions', [SetupController::class, 'suggestions'])->name('custom-approval.suggestions');

    Route::get('/monitoring', [MonitoringController::class, 'index'])->name('custom-approval.monitoring.index');
    Route::get('/monitoring/{id}', [MonitoringController::class, 'show'])->name('custom-approval.monitoring.show');
});

// --- Public: approval page (tanpa login, token per step) ---
// Didaftarkan SETELAH route literal di atas (lihat catatan di atas).
Route::get('/custom-approval/{token}', [PublicApprovalController::class, 'show'])
    ->name('custom-approval.show');
Route::post('/custom-approval/{token}/respond', [PublicApprovalController::class, 'respond'])
    ->middleware('throttle:'.config('custom_approval.public_throttle', '10,1'))
    ->name('custom-approval.respond');

// --- Req 4: validasi procurement atas PROJECT (disubmit role demo) ---
Route::get('/procurement/project-check/{token}', [ProcurementProjectController::class, 'show'])
    ->name('procurement.project-check');
Route::post('/procurement/project-check/{token}/respond', [ProcurementProjectController::class, 'respond'])
    ->middleware('throttle:'.config('custom_approval.public_throttle', '10,1'))
    ->name('procurement.project-check.respond');
Route::middleware(['web'])->get('/demo/procurement/project-monitoring', [ProcurementProjectController::class, 'index'])
    ->name('procurement.project-monitoring.index');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
require __DIR__.'/admin/web.php';
