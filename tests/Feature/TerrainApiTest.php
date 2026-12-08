<?php

namespace Tests\Feature;

use App\Models\Terrain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TerrainApiTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(): array
    {
        return [
            'nom' => 'Terrain Montmorency',
            'adresse' => '100 rue du Sport',
            'type' => 'Interieur',
        ];
    }

    private function terrain(array $attributs = []): Terrain
    {
        return Terrain::factory()->create([
            ...$this->donnees(),
            ...$attributs,
        ]);
    }

    private function connecterAdmin(): User
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Sanctum::actingAs($admin);

        return $admin;
    }

    private function etat(Terrain $terrain): array
    {
        $etat = $terrain->fresh()->getAttributes();
        ksort($etat);

        return $etat;
    }

    public function test_la_liste_est_publique_et_paginee(): void
    {
        Terrain::factory()->count(11)->create($this->donnees());

        $this->getJson('/api/terrains')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 11)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->getJson('/api/terrains?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_une_liste_vide_retourne_200(): void
    {
        $this->getJson('/api/terrains')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_le_detail_expose_uniquement_les_champs_utiles(): void
    {
        $user = User::factory()->create();
        $terrain = $this->terrain(['user_id' => $user->id]);

        $this->getJson("/api/terrains/{$terrain->id}")
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    'id' => $terrain->id,
                    ...$this->donnees(),
                    'image_url' => null,
                    'proprietaire' => [
                        'id' => $user->id,
                        'name' => $user->name,
                    ],
                ],
            ]);
    }

    public function test_un_terrain_inexistant_retourne_404(): void
    {
        $this->getJson('/api/terrains/999999')
            ->assertNotFound();
    }

    public function test_un_admin_peut_creer_un_terrain(): void
    {
        $admin = $this->connecterAdmin();

        $response = $this->postJson('/api/terrains', $this->donnees())
            ->assertCreated()
            ->assertJsonPath('data.nom', 'Terrain Montmorency')
            ->assertJsonPath('data.proprietaire.id', $admin->id);

        $this->assertDatabaseCount('terrains', 1);

        $this->assertDatabaseHas('terrains', [
            'id' => $response->json('data.id'),
            ...$this->donnees(),
            'user_id' => $admin->id,
        ]);
    }

    public function test_le_client_ne_peut_pas_imposer_le_proprietaire(): void
    {
        $admin = $this->connecterAdmin();
        $autre = User::factory()->create();

        $this->postJson('/api/terrains', [
            ...$this->donnees(),
            'user_id' => $autre->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.proprietaire.id', $admin->id);

        $this->assertDatabaseHas('terrains', [
            'nom' => 'Terrain Montmorency',
            'user_id' => $admin->id,
        ]);

        $this->assertDatabaseMissing('terrains', [
            'user_id' => $autre->id,
        ]);
    }

    public function test_les_donnees_invalides_empechent_la_creation(): void
    {
        $this->connecterAdmin();

        $cas = [
            ['nom', ''],
            ['nom', str_repeat('A', 41)],
            ['adresse', ''],
            ['adresse', str_repeat('A', 61)],
            ['type', 'Inconnu'],
        ];

        foreach ($cas as [$champ, $valeur]) {
            $this->postJson('/api/terrains', [
                ...$this->donnees(),
                $champ => $valeur,
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors($champ);

            $this->assertDatabaseCount('terrains', 0);
        }
    }

    public function test_un_admin_peut_modifier_avec_put_sans_changer_le_proprietaire(): void
    {
        $this->connecterAdmin();
        $proprietaire = User::factory()->create();
        $autre = User::factory()->create();
        $terrain = $this->terrain(['user_id' => $proprietaire->id]);

        $this->putJson("/api/terrains/{$terrain->id}", [
            ...$this->donnees(),
            'nom' => 'Terrain modifie',
            'user_id' => $autre->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Terrain modifie')
            ->assertJsonPath('data.proprietaire.id', $proprietaire->id);

        $this->assertDatabaseHas('terrains', [
            'id' => $terrain->id,
            'nom' => 'Terrain modifie',
            'user_id' => $proprietaire->id,
        ]);
    }

    public function test_un_put_incomplet_est_refuse_et_conserve_les_donnees(): void
    {
        $this->connecterAdmin();
        $terrain = $this->terrain();
        $avant = $this->etat($terrain);

        $this->putJson("/api/terrains/{$terrain->id}", [
            'nom' => 'Terrain modifie',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['adresse', 'type']);

        $this->assertSame($avant, $this->etat($terrain));
    }

    public function test_patch_permet_une_modification_partielle(): void
    {
        $this->connecterAdmin();
        $terrain = $this->terrain();

        $this->patchJson("/api/terrains/{$terrain->id}", [
            'nom' => 'Nouveau nom',
        ])
            ->assertOk()
            ->assertJsonPath('data.nom', 'Nouveau nom')
            ->assertJsonPath('data.adresse', $terrain->adresse);

        $this->assertDatabaseHas('terrains', [
            'id' => $terrain->id,
            'nom' => 'Nouveau nom',
            'adresse' => $terrain->adresse,
            'type' => $terrain->type,
        ]);
    }

    public function test_un_visiteur_ne_peut_pas_ecrire(): void
    {
        $terrain = $this->terrain();
        $avant = $this->etat($terrain);

        $this->postJson('/api/terrains', $this->donnees())
            ->assertUnauthorized();

        $this->putJson(
            "/api/terrains/{$terrain->id}",
            [...$this->donnees(), 'nom' => 'Interdit']
        )->assertUnauthorized();

        $this->deleteJson("/api/terrains/{$terrain->id}")
            ->assertUnauthorized();

        $this->assertDatabaseCount('terrains', 1);
        $this->assertSame($avant, $this->etat($terrain));
    }

    public function test_un_joueur_ne_peut_pas_ecrire_meme_sur_son_terrain(): void
    {
        $joueur = User::factory()->create([
            'role' => User::ROLE_JOUEUR,
        ]);

        $terrain = $this->terrain(['user_id' => $joueur->id]);
        $avant = $this->etat($terrain);

        Sanctum::actingAs($joueur);

        $this->postJson('/api/terrains', $this->donnees())
            ->assertForbidden();

        $this->putJson(
            "/api/terrains/{$terrain->id}",
            [...$this->donnees(), 'nom' => 'Interdit']
        )->assertForbidden();

        $this->deleteJson("/api/terrains/{$terrain->id}")
            ->assertForbidden();

        $this->assertDatabaseCount('terrains', 1);
        $this->assertSame($avant, $this->etat($terrain));
    }

    public function test_un_admin_peut_supprimer_un_terrain(): void
    {
        $this->connecterAdmin();
        $terrain = $this->terrain();

        $this->deleteJson("/api/terrains/{$terrain->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('terrains', [
            'id' => $terrain->id,
        ]);
    }

    public function test_modifier_ou_supprimer_un_terrain_absent_retourne_404(): void
    {
        $this->connecterAdmin();

        $this->putJson('/api/terrains/999999', $this->donnees())
            ->assertNotFound();

        $this->deleteJson('/api/terrains/999999')
            ->assertNotFound();

        $this->assertDatabaseCount('terrains', 0);
    }

    public function test_un_admin_peut_creer_un_terrain_avec_image(): void
    {
        Storage::fake('public');
        $this->connecterAdmin();

        $response = $this->post('/api/terrains', [
            ...$this->donnees(),
            'image' => UploadedFile::fake()->image('terrain.png'),
        ], ['Accept' => 'application/json'])
            ->assertCreated();

        $terrain = Terrain::findOrFail($response->json('data.id'));

        $this->assertNotEmpty($terrain->image_path);
        Storage::disk('public')->assertExists($terrain->image_path);

        $response->assertJsonPath(
            'data.image_url',
            Storage::disk('public')->url($terrain->image_path)
        );
    }

    public function test_un_faux_fichier_image_est_refuse(): void
    {
        Storage::fake('public');
        $this->connecterAdmin();

        $this->post('/api/terrains', [
            ...$this->donnees(),
            'image' => UploadedFile::fake()->create(
                'document.txt',
                10,
                'text/plain'
            ),
        ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseCount('terrains', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_supprimer_un_terrain_supprime_aussi_son_image(): void
    {
        Storage::fake('public');
        $this->connecterAdmin();

        $path = UploadedFile::fake()->image('terrain.png')
            ->store('terrains', 'public');

        $terrain = $this->terrain(['image_path' => $path]);

        $this->deleteJson("/api/terrains/{$terrain->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('terrains', [
            'id' => $terrain->id,
        ]);

        Storage::disk('public')->assertMissing($path);
    }
}