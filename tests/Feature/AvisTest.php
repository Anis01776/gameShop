<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Jeu;
use App\Models\Avis;
use App\Models\Boutique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvisTest extends TestCase
{
    use RefreshDatabase;

    private function achat(User $user, Jeu $jeu): void
    {
        Boutique::create(['user_id' => $user->id, 'jeu_id' => $jeu->id]);
    }

    public function test_acheteur_cree_modifie_et_supprime_son_avis(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $this->achat($user, $jeu);
        $this->actingAs($user)->post(route('avis.store', $jeu), ['commentaire' => 'Excellent jeu', 'etoiles' => 5])->assertRedirect(route('jeux.show', $jeu));
        $avis = Avis::firstOrFail();
        $this->assertDatabaseHas('avis', ['user_id' => $user->id, 'jeu_id' => $jeu->id, 'etoiles' => 5, 'commentaire' => 'Excellent jeu']);
        $this->get(route('avis.show', $avis))->assertRedirect(route('jeux.show', $jeu).'#avis-'.$avis->id);
        $this->put(route('avis.update', $avis), ['commentaire' => 'Bon jeu', 'etoiles' => 4])->assertRedirect(route('jeux.show', $jeu));
        $this->assertDatabaseHas('avis', ['id' => $avis->id, 'commentaire' => 'Bon jeu', 'etoiles' => 4]);
        $this->delete(route('avis.destroy', $avis))->assertRedirect(route('jeux.show', $jeu));
        $this->assertModelMissing($avis);
    }

    public function test_creation_refusee_sans_achat_ou_si_doublon(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $data = ['commentaire' => 'Excellent jeu', 'etoiles' => 5];
        $this->post(route('avis.store', $jeu), $data)->assertRedirect(route('login'));
        $this->actingAs($user)->post(route('avis.store', $jeu), $data)->assertForbidden();
        $this->assertDatabaseCount('avis', 0);
        $this->achat($user, $jeu);
        $this->post(route('avis.store', $jeu), ['commentaire' => '', 'etoiles' => 6])->assertSessionHasErrors(['commentaire', 'etoiles']);
        $this->assertDatabaseCount('avis', 0);
        $this->post(route('avis.store', $jeu), $data)->assertRedirect(route('jeux.show', $jeu));
        $avant = Avis::firstOrFail()->getRawOriginal();
        $this->post(route('avis.store', $jeu), $data)->assertForbidden();
        $this->assertDatabaseCount('avis', 1);
        $this->assertDatabaseHas('avis', $avant);
    }

    public function test_modification_invalide_et_acces_autrui_refuses(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $avis = Avis::factory()->create(['user_id' => $owner->id, 'commentaire' => 'Bon jeu']);
        $avant = $avis->fresh()->getRawOriginal();
        $this->actingAs($owner)->put(route('avis.update', $avis), ['commentaire' => 'a', 'etoiles' => -1])->assertSessionHasErrors(['commentaire', 'etoiles']);
        $this->assertSame($avant, $avis->fresh()->getRawOriginal());
        $this->actingAs(User::factory()->create(['role' => 'user']))->put(route('avis.update', $avis), ['commentaire' => 'Autre avis', 'etoiles' => 2])->assertForbidden();
        $this->delete(route('avis.destroy', $avis))->assertForbidden();
        $this->assertSame($avant, $avis->fresh()->getRawOriginal());
        $this->get(route('avis.show', 999999))->assertNotFound();
    }

}
