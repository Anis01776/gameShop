<?php

namespace Tests\Feature;

use App\Models\Jeu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReductionTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(Jeu $jeu, array $extra = []): array
    {
        return array_replace(['nomJeu' => $jeu->nomJeu, 'prix' => 100,
            'description' => 'Une description suffisamment longue pour le jeu.',
            'categorie' => 'RPG', 'reduction' => 25, 'date_limite_reduction' => today()->addDays(3)->toDateString()], $extra);
    }

    public function test_gestionnaire_active_une_reduction(): void
    {
        $jeu = Jeu::factory()->create(['nomJeu' => 'Jeu reduction', 'reduction' => 0, 'date_limite_reduction' => null, 'image_path' => 'jeux/test.png']);
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))
            ->put(route('jeux.update', $jeu), $this->donnees($jeu))->assertRedirect(route('jeux.show', $jeu));
        $this->assertEquals(25, $jeu->fresh()->reduction);
        $this->assertSame(75.0, $jeu->fresh()->prixFinal());
    }

    public function test_reduction_sans_date_ou_date_passee_est_refusee(): void
    {
        $jeu = Jeu::factory()->create(['nomJeu' => 'Jeu reduction', 'reduction' => 0, 'date_limite_reduction' => null, 'image_path' => 'jeux/test.png']);
        $avant = $jeu->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]));
        foreach ([null, today()->subDay()->toDateString()] as $date) {
            $this->put(route('jeux.update', $jeu), $this->donnees($jeu, ['date_limite_reduction' => $date]))
                ->assertSessionHasErrors('date_limite_reduction');
            $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
        }
    }

    public function test_reduction_active_ne_peut_pas_etre_modifiee_depuis_blade(): void
    {
        $date = today()->addDays(3)->toDateString();
        $jeu = Jeu::factory()->create(['nomJeu' => 'Jeu reduction', 'reduction' => 25, 'date_limite_reduction' => $date, 'image_path' => 'jeux/test.png']);
        $avant = $jeu->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]));
        $this->put(route('jeux.update', $jeu), $this->donnees($jeu, ['reduction' => 50]))->assertSessionHasErrors('reduction');
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
        $this->put(route('jeux.update', $jeu), $this->donnees($jeu, ['date_limite_reduction' => today()->addDays(4)->toDateString()]))
            ->assertSessionHasErrors('date_limite_reduction');
        $this->assertSame($avant, $jeu->fresh()->getRawOriginal());
    }

    public function test_scheduler_expire_uniquement_les_reductions_passees(): void
    {
        $this->travelTo(now()->startOfMinute());
        $expire = Jeu::factory()->create(['reduction' => 25, 'date_limite_reduction' => today()->subDay()]);
        $actif = Jeu::factory()->create(['reduction' => 25, 'date_limite_reduction' => today()]);
        $this->artisan('schedule:run')->assertExitCode(0);
        $this->assertEquals(0, $expire->fresh()->reduction);
        $this->assertNull($expire->fresh()->date_limite_reduction);
        $this->assertEquals(25, $actif->fresh()->reduction);
        $this->assertNotNull($actif->fresh()->date_limite_reduction);
    }
}
