<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TerrainController;
use Illuminate\Support\Facades\Route;

Route::post('/connexion', [AuthController::class, 'login'])
    ->middleware('throttle:6,1')
    ->name('api.login');

Route::middleware('throttle:60,1')->group(function () {
    Route::apiResource('terrains', TerrainController::class)
        ->only(['index', 'show'])
        ->names('api.terrains');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'me'])
            ->name('api.user');

        Route::post('/deconnexion', [AuthController::class, 'logout'])
            ->name('api.logout');

        Route::apiResource('terrains', TerrainController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('api.terrains');
    });
});