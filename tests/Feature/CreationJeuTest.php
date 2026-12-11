<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use Tests\TestCase;

class CreationJeuTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_une_personne_connecte_peut_creer_un_jeu(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'role' => 'manager']);

        $response = $this->actingAs($user)->post(route('jeux.store'), [
            'nomJeu' => 'Jeu teste',
            'prix' => 99,
            'description' => 'description teste de 30 mot ou plus car doit passer',
            'reduction' => 0,
            'categorie' => 'Horreur',
            'published_at' => now(),
            'image' => UploadedFile::fake()->image('test.png'),
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('jeux', [
            'nomJeu' => 'Jeu teste',
            'prix' => 99,
            'description' => 'description teste de 30 mot ou plus car doit passer',
            'reduction' => 0,
            'categorie' => 'Horreur',
        ]);
    }

    public function test_un_nom_de_jeu_vide_est_refuse(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'role' => 'manager']);

        $this->actingAs($user)->post(route('jeux.store'), [
            'prix' => 99,
            'description' => 'test fail',
            'reduction' => 10,
            'categorie' => 'Horreur',
        ])->assertSessionHasErrors('nomJeu');

        $this->assertDatabaseCount('jeux', 0);
    }

    public function test_un_utilisateur_peut_pas_creer_de_jeu(): void
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'role' => 'user']);

        $this->actingAs($user)->post(route('jeux.store'), [
            'nomJeu' => 'Jeu teste',
            'prix' => 99,
            'description' => 'description teste de 30 mot ou plus car doit passer',
            'reduction' => 10,
            'categorie' => 'Horreur',
            'published_at' => now(),
            'date_limite_reduction' => '2026-12-12',
            'image' => UploadedFile::fake()->image('test.png'),
        ])->assertForbidden();

        $this->assertDatabaseCount('jeux', 0);
    }

    public function test_un_invite_peut_pas_creer_de_jeu(): void
    {
        $this->post(route('jeux.store'), [
            'nomJeu' => 'Jeu teste',
            'prix' => 99,
            'description' => 'description teste de 30 mot ou plus car doit passer',
            'reduction' => 10,
            'categorie' => 'Horreur',
            'published_at' => now(),
        ])->assertRedirect(route('login'));
        $this->assertDatabaseCount('jeux', 0);
    }
}
