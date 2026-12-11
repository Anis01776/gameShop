<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Jeu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JeuApiTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(): array
    {
        return ['nomJeu' => 'Jeu API', 'prix' => 100, 'description' => 'Une description suffisamment longue pour ce jeu.', 'categorie' => 'RPG', 'reduction' => 0];
    }

    public function test_consultation_publique(): void
    {
        $jeu = Jeu::factory()->create(['prix' => 100, 'reduction' => 25, 'date_limite_reduction' => today()->addDay()]);
        $cache = Jeu::factory()->nonPublie()->create();
        $this->getJson('/api/jeux')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $jeu->id);
        $this->getJson('/api/jeux/'.$jeu->id)->assertOk()->assertJsonPath('data.game_name', $jeu->nomJeu)->assertJsonPath('data.final_price', fn ($prix) => is_numeric($prix) && (float) $prix === 75.0);
        $this->getJson('/api/jeux/'.$cache->id)->assertNotFound();
        $this->getJson('/api/jeux/999999')->assertNotFound();
    }

    public function test_gestionnaire_cree_modifie_supprime(): void
    {
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]));
        $id = $this->postJson('/api/jeux', $this->donnees())->assertCreated()->json('data.id');
        $this->assertDatabaseHas('jeux', ['id' => $id, 'nomJeu' => 'Jeu API']);
        $this->patchJson('/api/jeux/'.$id, ['prix' => 50])->assertOk()
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.game_name', 'Jeu API');
        $this->assertDatabaseHas('jeux', ['id' => $id, 'prix' => 50]);
        $this->deleteJson('/api/jeux/'.$id)->assertNoContent();
        $this->assertDatabaseMissing('jeux', ['id' => $id]);
    }

    public function test_ecritures_non_autorisees(): void
    {
        $jeu = Jeu::factory()->create(['reduction' => 0, 'date_limite_reduction' => null]);
        $avant = $jeu->fresh()->getRawOriginal();
        $this->postJson('/api/jeux', $this->donnees())->assertUnauthorized();
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(['role' => 'user']));
        $this->postJson('/api/jeux', $this->donnees())->assertForbidden();
        $this->patchJson('/api/jeux/'.$jeu->id, ['prix' => 50])->assertForbidden();
        $this->deleteJson('/api/jeux/'.$jeu->id)->assertForbidden();
        $this->assertDatabaseCount('jeux', 1);
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
    }

    public function test_ecritures_invalides(): void
    {
        $jeu = Jeu::factory()->create(['reduction' => 0, 'date_limite_reduction' => null]);
        $avant = $jeu->fresh()->getRawOriginal();
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]));
        $this->postJson('/api/jeux', array_replace($this->donnees(), ['prix' => -1]))->assertUnprocessable()->assertJsonValidationErrors('prix');
        $this->patchJson('/api/jeux/'.$jeu->id, ['reduction' => 25])->assertUnprocessable()->assertJsonValidationErrors('date_limite_reduction');
        $this->assertDatabaseCount('jeux', 1);
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
        $this->deleteJson('/api/jeux/999999')->assertNotFound();
    }

}
