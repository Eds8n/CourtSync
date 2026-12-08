<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthentificationApiTest extends TestCase
{
    use RefreshDatabase;

    private function utilisateur(): User
    {
        return User::factory()->create([
            'email' => 'edson@example.test',
            'password' => 'MotDePasse-Test123!',
            'role' => User::ROLE_JOUEUR,
        ]);
    }

    // Réinitialise l'authentification entre deux requêtes du même test.
    private function oublierAuthentification(): void
    {
        $this->app['auth']->forgetGuards();
    }

    public function test_la_connexion_fournit_un_jeton_utilisable(): void
{
    $user = $this->utilisateur();
    $this->travelTo(now()->startOfSecond());

        $response = $this->postJson('/api/connexion', [
            'email' => $user->email,
            'password' => 'MotDePasse-Test123!',
            'device_name' => 'Postman',
        ])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('user.email', $user->email)
            ->assertJsonMissingPath('user.password');

        $token = $response->json('token');

        $this->assertNotEmpty($token);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $stocke = PersonalAccessToken::findToken($token);

        $this->assertNotNull($stocke);
        $this->assertSame('Postman', $stocke->name);
        $this->assertTrue($stocke->tokenable->is($user));
        $this->assertTrue(
            $stocke->expires_at->equalTo(now()->addHours(24)->startOfSecond())
        );

        $this->oublierAuthentification();

        $this->getJson('/api/user', [
            'Authorization' => 'Bearer ' . $token,
        ])
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => User::ROLE_JOUEUR,
                ],
            ]);
    }

    public function test_un_mauvais_mot_de_passe_ne_cree_pas_de_jeton(): void
    {
        $user = $this->utilisateur();

        $this->postJson('/api/connexion', [
            'email' => $user->email,
            'password' => 'MauvaisMotDePasse',
        ])
            ->assertUnauthorized()
            ->assertJsonMissingPath('token');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_un_compte_inexistant_ne_peut_pas_se_connecter(): void
    {
        $this->postJson('/api/connexion', [
            'email' => 'inconnu@example.test',
            'password' => 'MotDePasse-Test123!',
        ])
            ->assertUnauthorized()
            ->assertJsonMissingPath('token');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_les_champs_obligatoires_sont_valides(): void
    {
        $this->postJson('/api/connexion', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_le_profil_sans_jeton_est_refuse(): void
    {
        $this->getJson('/api/user')
            ->assertUnauthorized();
    }

    public function test_un_jeton_invalide_est_refuse(): void
    {
        $this->getJson('/api/user', [
            'Authorization' => 'Bearer jeton-invalide',
        ])->assertUnauthorized();
    }

    public function test_un_jeton_expire_est_refuse(): void
    {
        $user = $this->utilisateur();

        $token = $user->createToken(
            'Expire',
            ['*'],
            now()->subMinute()
        )->plainTextToken;

        $this->getJson('/api/user', [
            'Authorization' => 'Bearer ' . $token,
        ])->assertUnauthorized();
    }

    public function test_la_deconnexion_revoque_uniquement_le_jeton_utilise(): void
    {
        $user = $this->utilisateur();

        $token = $user->createToken('Appareil 1')->plainTextToken;
        $autreToken = $user->createToken('Appareil 2')->plainTextToken;

        $this->postJson('/api/deconnexion', [], [
            'Authorization' => 'Bearer ' . $token,
        ])->assertOk();

        $this->assertNull(PersonalAccessToken::findToken($token));
        $this->assertNotNull(PersonalAccessToken::findToken($autreToken));
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->oublierAuthentification();

        $this->getJson('/api/user', [
            'Authorization' => 'Bearer ' . $token,
        ])->assertUnauthorized();

        $this->oublierAuthentification();

        $this->getJson('/api/user', [
            'Authorization' => 'Bearer ' . $autreToken,
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_les_tentatives_de_connexion_sont_limitees(): void
    {
        $donnees = [
            'email' => 'inconnu@example.test',
            'password' => 'MauvaisMotDePasse',
        ];

        for ($tentative = 0; $tentative < 6; $tentative++) {
            $this->postJson('/api/connexion', $donnees)
                ->assertUnauthorized();
        }

        $this->postJson('/api/connexion', $donnees)
            ->assertStatus(429);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}