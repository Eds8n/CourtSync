<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CourtSyncAuthController extends Controller
{
    // Connexion d'un utilisateur CourtSync
    public function login(Request $request)
    {
        $donnees = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $utilisateur = User::where(
            'email',
            $donnees['email']
        )->first();

        if (
            !$utilisateur ||
            !Hash::check(
                $donnees['password'],
                $utilisateur->password
            )
        ) {
            throw ValidationException::withMessages([
                'email' => ['Identifiants invalides.'],
            ]);
        }

        $token = $utilisateur
            ->createToken('DAREUP-Android')
            ->plainTextToken;

        return response()->json([
            'utilisateur' => [
                'id' => $utilisateur->id,
                'nom' => $utilisateur->name,
                'courriel' => $utilisateur->email,
            ],
            'token' => $token,
        ]);
    }

    // Récupérer le compte actuellement authentifié
    public function me(Request $request)
    {
        $utilisateur = $request->user();

        return response()->json([
            'id' => $utilisateur->id,
            'nom' => $utilisateur->name,
            'courriel' => $utilisateur->email,
        ]);
    }

    // Déconnexion : révoquer le jeton
    public function logout(Request $request)
    {
        $request->user()
            ->currentAccessToken()
            ->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.'
        ]);
    }
}
