<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\Jeu;

class JeuApiTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    use RefreshDatabase;

    public function test_index_retourne_les_jeux_publies(): void
    {
        Jeu::factory()->count(2)->create();
        Jeu::factory()->nonPublie()->create();

        $this->getJson('/api/jeux')->assertOk()->assertJsonCount(2, 'data');
    }
}
