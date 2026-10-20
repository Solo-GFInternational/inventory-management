<?php

use App\Http\Controllers\AssetAssignmentController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\Settings\AuditLogController;
use App\Http\Controllers\Settings\CategoryController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

/*
 * The URL printed in every QR code. Public, so any phone can open it; signed-out
 * scanners are sent through sign-in and then straight on to the item's page.
 */
Route::get('i/{code}', ScanController::class)->name('scan');

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:6,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('inventory/{asset}/qr-code', [AssetController::class, 'qrCode'])->name('assets.qr-code');
    Route::get('inventory/{asset}/label', [AssetController::class, 'label'])->name('assets.label');
    Route::patch('inventory/{asset}/restore', [AssetController::class, 'restore'])->name('assets.restore');
    Route::post('inventory/{asset}/assignment', [AssetAssignmentController::class, 'store'])->name('assets.assign');
    Route::delete('inventory/{asset}/assignment', [AssetAssignmentController::class, 'destroy'])->name('assets.return');
    Route::resource('inventory', AssetController::class)
        ->parameters(['inventory' => 'asset'])
        ->names('assets');

    Route::resource('employees', EmployeeController::class)->except(['create', 'edit']);

    Route::prefix('settings')->name('settings.')->middleware('can:manage-settings')->group(function () {
        Route::get('/', [SettingsController::class, 'edit'])->name('edit');
        Route::put('/', [SettingsController::class, 'update'])->name('update');
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('audit-trail', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
