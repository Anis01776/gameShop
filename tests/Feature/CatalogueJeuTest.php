<?php

namespace Tests\Feature;

use App\Models\Jeu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogueJeuTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_affiche_uniquement_les_jeux_publies(): void
    {
        $visible = Jeu::factory()->create(['nomJeu' => 'Visible Elden']);
        $cache = Jeu::factory()->nonPublie()->create(['nomJeu' => 'Secret Elden']);
        $this->get(route('home'))->assertOk()->assertViewIs('jeux.index')
            ->assertSee($visible->nomJeu)->assertDontSee($cache->nomJeu);
    }

    public function test_catalogue_est_pagine(): void
    {
        Jeu::factory()->count(12)->create();
        $this->get(route('jeux.index'))->assertOk()->assertViewHas('jeux',
            fn ($jeux) => $jeux->total() === 12 && $jeux->count() === 10);
    }

    public function test_consultation_affiche_le_jeu_attendu(): void
    {
        $jeu = Jeu::factory()->create(['nomJeu' => 'Jeu catalogue', 'description' => 'Description du jeu pour la consultation.']);
        $this->get(route('jeux.show', $jeu))->assertOk()->assertViewHas('jeu', fn ($resultat) => $resultat->is($jeu))
            ->assertSee($jeu->nomJeu)->assertSee($jeu->description);
    }

    public function test_jeu_non_publie_ou_inexistant_retourne_404(): void
    {
        $jeu = Jeu::factory()->nonPublie()->create();
        $this->get(route('jeux.show', $jeu))->assertNotFound();
        $this->get(route('jeux.show', 999999))->assertNotFound();
    }
}
