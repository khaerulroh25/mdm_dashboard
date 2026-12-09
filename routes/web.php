<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceOwnerController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\GooglePlayController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\EnterpriseController;
use App\Http\Controllers\TelemetryController;
use App\Http\Controllers\ProfileController;

/*
|--------------------------------------------------------------------------
| Public Device Telemetry API (No Session/CSRF)
|--------------------------------------------------------------------------
*/
Route::post('/api/telemetry/location', [TelemetryController::class, 'reportLocation'])->name('telemetry.location');

/*
|--------------------------------------------------------------------------
| Authentication Routes (Public)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/login', [AuthController::class, 'loginAction'])->name('login.action');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'registerAction'])->name('register.action');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Billing Suspended Page (Accessible when branch is in Stage 4 Suspended)
Route::get('/billing/suspended', [BranchController::class, 'billingSuspended'])->name('billing.suspended')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Authenticated Dashboard & Module Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'billing.access'])->group(function () {
    // Dashboard
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Account Self-Service Password Change (All Authenticated Users)
    Route::get('/account/password', [ProfileController::class, 'editPassword'])->name('account.password');
    Route::put('/account/password', [ProfileController::class, 'updatePassword'])->name('account.password.update');

    // Devices Management
    Route::prefix('devices')->name('devices.')->group(function () {
        Route::get('/', [DeviceController::class, 'index'])->name('index')->middleware('permission:devices.view');
        Route::get('/offline-alerts', [DeviceController::class, 'offlineAlerts'])->name('offline-alerts')->middleware('permission:devices.view');
        Route::post('/sync', [DeviceController::class, 'sync'])->name('sync')->middleware(['permission:devices.sync', 'trial.active']);
        Route::get('/{device}', [DeviceController::class, 'show'])->name('show')->middleware('permission:devices.view');
        Route::post('/{device}/command', [DeviceController::class, 'issueCommand'])->name('command')->middleware(['permission:devices.command', 'trial.active']);
        Route::post('/{device}/policy', [DeviceController::class, 'updatePolicy'])->name('policy')->middleware(['permission:devices.command', 'trial.active']);
        Route::post('/{device}/lock', [DeviceController::class, 'lockDevice'])->name('lock')->middleware(['permission:devices.command', 'trial.active']);
        Route::post('/{device}/unlock', [DeviceController::class, 'unlockDevice'])->name('unlock')->middleware(['permission:devices.command', 'trial.active']);
        Route::post('/{device}/release', [DeviceController::class, 'releaseDevice'])->name('release')->middleware('permission:devices.release');
        Route::post('/{device}/restore-installment', [DeviceController::class, 'restoreInstallment'])->name('restore-installment')->middleware('permission:devices.release');
        Route::post('/{device}/branch', [DeviceController::class, 'updateBranch'])->name('branch')->middleware('permission:branches.manage,devices.edit');
        Route::post('/{device}/rename-model', [DeviceController::class, 'updateMarketingName'])->name('rename-model')->middleware('permission:devices.edit');
        Route::delete('/{device}', [DeviceController::class, 'unenroll'])->name('unenroll')->middleware('permission:devices.delete');
        Route::delete('/{device}/permanent', [DeviceController::class, 'destroyPermanent'])->name('destroy-permanent')->middleware('permission:devices.delete');
    });

    // Device Owners
    Route::post('/owners', [DeviceOwnerController::class, 'store'])->name('owners.store')->middleware('permission:devices.edit');

    // Policies
    Route::prefix('policies')->name('policies.')->group(function () {
        Route::get('/', [PolicyController::class, 'index'])->name('index')->middleware('permission:policies.view');
        Route::get('/create', [PolicyController::class, 'create'])->name('create')->middleware('permission:policies.manage');
        Route::post('/', [PolicyController::class, 'store'])->name('store')->middleware('permission:policies.manage');
        Route::get('/{id}/edit', [PolicyController::class, 'edit'])->name('edit')->middleware('permission:policies.manage');
        Route::put('/{id}', [PolicyController::class, 'update'])->name('update')->middleware('permission:policies.manage');
        Route::delete('/{id}', [PolicyController::class, 'destroy'])->name('destroy')->middleware('permission:policies.manage');
        Route::post('/{id}/apps', [PolicyController::class, 'addApp'])->name('add-app')->middleware('permission:policies.manage');
    });

    // Google Play Apps
    Route::prefix('apps')->name('apps.')->group(function () {
        Route::get('/', [GooglePlayController::class, 'index'])->name('index')->middleware('permission:apps.view');
        Route::get('/search', [GooglePlayController::class, 'search'])->name('search')->middleware('permission:apps.create,apps.view');
        Route::get('/lookup', [GooglePlayController::class, 'lookup'])->name('lookup')->middleware('permission:apps.create,apps.view');
        Route::get('/download-location-apk', [TelemetryController::class, 'downloadApk'])->name('download-location-apk')->middleware('permission:apps.view');
        Route::post('/', [GooglePlayController::class, 'store'])->name('store')->middleware('permission:apps.create');
        Route::delete('/{id}', [GooglePlayController::class, 'destroy'])->name('destroy')->middleware('permission:apps.delete');
    });

    // Enrollment QR
    Route::prefix('enrollment')->name('enrollment.')->group(function () {
        Route::get('/', [EnrollmentController::class, 'index'])->name('index')->middleware('permission:enrollment.manage');
        Route::get('/preview-id', [EnrollmentController::class, 'previewId'])->name('preview-id')->middleware('permission:enrollment.manage');
        Route::post('/generate', [EnrollmentController::class, 'generate'])->name('generate')->middleware(['permission:enrollment.manage', 'trial.active']);
    });

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:audit_logs.view');

    // Master Branches Management
    Route::post('branches/trial-settings', [BranchController::class, 'updateTrialSettings'])->name('branches.trial-settings')->middleware('permission:branches.manage');
    Route::post('branches/billing-settings', [BranchController::class, 'updateBillingSettings'])->name('branches.billing-settings')->middleware('permission:branches.manage');
    Route::post('branches/{branch}/upgrade', [BranchController::class, 'upgradeFromTrial'])->name('branches.upgrade')->middleware('permission:branches.manage');
    Route::post('branches/{branch}/start-billing', [BranchController::class, 'startBilling'])->name('branches.start-billing')->middleware('permission:branches.manage');
    Route::post('branches/{branch}/record-payment', [BranchController::class, 'recordPayment'])->name('branches.record-payment')->middleware('permission:branches.manage');
    Route::resource('branches', BranchController::class)->except(['show'])->middleware('permission:branches.manage');

    // Users Management
    Route::resource('users', UserController::class)->middleware('permission:users.manage');

    // Kelola Enterprise Google AMAPI (Superadmin Only)
    Route::prefix('enterprises')->name('enterprises.')->group(function () {
        Route::get('/', [EnterpriseController::class, 'index'])->name('index')->middleware('permission:users.manage');
        Route::post('/signup', [EnterpriseController::class, 'initiateSignup'])->name('signup')->middleware('permission:users.manage');
        Route::get('/callback', [EnterpriseController::class, 'callback'])->name('callback');
        Route::post('/test-connection', [EnterpriseController::class, 'testConnection'])->name('test')->middleware('permission:users.manage');
        Route::post('/upload-credentials', [EnterpriseController::class, 'uploadCredentials'])->name('upload-credentials')->middleware('permission:users.manage');
        Route::get('/{enterprise}', [EnterpriseController::class, 'show'])->name('show')->middleware('permission:users.manage');
        Route::post('/{enterprise}/sync-details', [EnterpriseController::class, 'syncDetails'])->name('sync-details')->middleware('permission:users.manage');
        Route::post('/{enterprise}/activate', [EnterpriseController::class, 'activate'])->name('activate')->middleware('permission:users.manage');
        Route::post('/{enterprise}/clone-policies', [EnterpriseController::class, 'clonePolicies'])->name('clone-policies')->middleware('permission:users.manage');
        Route::delete('/{enterprise}', [EnterpriseController::class, 'destroy'])->name('destroy')->middleware('permission:users.manage');
    });
});
