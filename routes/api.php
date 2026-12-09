<?php

use App\Http\Controllers\Api\UserApiController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:admin', 'module:users'])
    ->group(function () {
        Route::get('/pengguna', [UserApiController::class, 'index']);
        Route::get('/pengguna/{user}', [UserApiController::class, 'show']);
    });