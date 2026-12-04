<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CourtSyncAuthController;

// Connexion avec un compte CourtSync
Route::post(
    '/connexion',
    [CourtSyncAuthController::class, 'login']
)->middleware('throttle:5,1');

// Routes protégées par Laravel Sanctum
Route::middleware('auth:sanctum')->group(function () {

    // Récupérer les informations de l'utilisateur connecté
    Route::get(
        '/utilisateur',
        [CourtSyncAuthController::class, 'me']
    );

    // Déconnecter l'utilisateur CourtSync
    Route::post(
        '/deconnexion',
        [CourtSyncAuthController::class, 'logout']
    );

});
