<?php

use App\Http\Controllers\Api\MedicineApiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\SupplierController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me'])
            ->name('auth.me');

        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->name('auth.logout');

        Route::middleware('module:medicines')->group(function () {
            Route::get('/medicines', [MedicineApiController::class, 'index'])
                ->name('medicines.index');

            Route::get('/medicines/{medicine}', [MedicineApiController::class, 'show'])
                ->name('medicines.show');
        });

        Route::middleware('module:suppliers')->group(function () {
            Route::get('/suppliers', [SupplierController::class, 'index'])
                ->name('suppliers.index');

            Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])
                ->name('suppliers.show');

            Route::post('/suppliers', [SupplierController::class, 'store'])
                ->name('suppliers.store');

            Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])
                ->name('suppliers.update');

            Route::delete('/suppliers/{supplier}', [SupplierController::class, 'destroy'])
                ->name('suppliers.destroy');
        });
    });
});
