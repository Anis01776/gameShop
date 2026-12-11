<?php

namespace Tests\Feature;

use App\Models\Jeu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CreationJeuTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $modifications = []): array
    {
        return array_replace([
            'nomJeu' => 'Jeu Test', 'prix' => 49.99,
            'description' => 'Une description suffisamment longue pour le jeu.',
            'reduction' => 0, 'categorie' => 'RPG',
            'image' => UploadedFile::fake()->image('jeu.png'),
        ], $modifications);
    }

    public function test_gestionnaire_peut_creer_un_jeu(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $this->actingAs($manager)->get(route('jeux.create'))->assertOk();
        $response = $this->post(route('jeux.store'), $this->donnees());
        $jeu = Jeu::where('nomJeu', 'Jeu Test')->firstOrFail();
        $response->assertRedirect(route('jeux.show', $jeu));
        $this->assertEquals(49.99, $jeu->prix);
        $this->assertSame('RPG', $jeu->categorie);
        $this->assertNotNull($jeu->published_at);
        Storage::disk($this->uploadDisk)->assertExists($jeu->image_path);
    }

    public function test_creation_invalide_necrit_rien(): void
    {
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $this->actingAs($manager)->post(route('jeux.store'), $this->donnees([
            'nomJeu' => '', 'prix' => -1, 'description' => 'court',
            'reduction' => 76, 'categorie' => 'Inconnue', 'image' => null,
        ]))->assertSessionHasErrors(['nomJeu', 'prix', 'description', 'reduction', 'categorie', 'image']);
        $this->assertDatabaseCount('jeux', 0);
        $this->assertSame([], Storage::disk($this->uploadDisk)->allFiles());
    }

    public function test_membre_ne_peut_pas_creer_de_jeu(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))->get(route('jeux.create'))->assertForbidden();
        $this->post(route('jeux.store'), $this->donnees())->assertForbidden();
        $this->assertDatabaseCount('jeux', 0);
        $this->assertSame([], Storage::disk($this->uploadDisk)->allFiles());
    }

    public function test_invite_ne_peut_pas_creer_de_jeu(): void
    {
        $this->post(route('jeux.store'), $this->donnees())->assertRedirect(route('login'));
        $this->assertDatabaseCount('jeux', 0);
    }

    public function test_gestionnaire_non_verifie_ne_peut_pas_creer_de_jeu(): void
    {
        $manager = User::factory()->unverified()->create(['role' => User::ROLE_MANAGER]);
        $this->actingAs($manager)->post(route('jeux.store'), $this->donnees())
            ->assertRedirect(route('verification.notice'));
        $this->assertDatabaseCount('jeux', 0);
    }

    public function test_nom_duplique_est_refuse(): void
    {
        $jeu = Jeu::factory()->create(['nomJeu' => 'Jeu Test']);
        $avant = $jeu->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))
            ->post(route('jeux.store'), $this->donnees())->assertSessionHasErrors('nomJeu');
        $this->assertDatabaseCount('jeux', 1);
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
    }
}
