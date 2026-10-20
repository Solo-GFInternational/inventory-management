<?php

use App\Http\Controllers\Api\V1\AssetAssignmentController;
use App\Http\Controllers\Api\V1\AssetController;
use App\Http\Controllers\Api\V1\AssetQrCodeController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('auth.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');

        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('employees', EmployeeController::class);

        Route::apiResource('assets', AssetController::class);
        Route::get('assets/{asset}/qr-code', AssetQrCodeController::class)->name('assets.qr-code');
        Route::get('assets/{asset}/assignments', [AssetAssignmentController::class, 'index'])->name('assets.assignments.index');
        Route::post('assets/{asset}/assign', [AssetAssignmentController::class, 'assign'])->name('assets.assign');
        Route::post('assets/{asset}/return', [AssetAssignmentController::class, 'return'])->name('assets.return');
    });
});
