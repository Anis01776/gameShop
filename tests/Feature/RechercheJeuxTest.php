<?php

namespace Tests\Feature;

use App\Models\Jeu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RechercheJeuxTest extends TestCase
{
    use RefreshDatabase;

    public function test_recherche_retourne_uniquement_les_jeux_publies_correspondants(): void
    {
        $jeu = Jeu::factory()->create(['nomJeu' => 'Elden Ring']);
        Jeu::factory()->create(['nomJeu' => 'Dark Souls']);
        Jeu::factory()->nonPublie()->create(['nomJeu' => 'Elden Secret']);
        $this->getJson(route('recherche.jeux', ['q' => 'Elden']))->assertOk()
            ->assertExactJson(['data' => [['id' => $jeu->id, 'label' => 'Elden Ring', 'url' => route('jeux.show', $jeu)]]]);
    }

    public function test_recherche_sans_resultat(): void
    {
        $this->getJson(route('recherche.jeux', ['q' => 'introuvable']))->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_recherche_limitee_a_huit_resultats_tries(): void
    {
        foreach (range(9, 1) as $i) {
            Jeu::factory()->create(['nomJeu' => 'Souls '.$i]);
        }
        $this->getJson(route('recherche.jeux', ['q' => 'Souls']))->assertOk()->assertJsonCount(8, 'data')
            ->assertJsonPath('data.0.label', 'Souls 1')->assertJsonPath('data.7.label', 'Souls 8');
    }

    public function test_recherche_invalide_retourne_422(): void
    {
        foreach (['', 'a', str_repeat('a', 51)] as $q) {
            $this->getJson(route('recherche.jeux', ['q' => $q]))->assertUnprocessable()->assertJsonValidationErrors('q');
        }
    }
}
