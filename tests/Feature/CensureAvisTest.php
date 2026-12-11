<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Avis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CensureAvisTest extends TestCase
{
    use RefreshDatabase;

    public function test_censure_envoie_notification_et_supprime_avis(): void
    {
        $avis = Avis::factory()->create(['commentaire' => 'Avis original']);
        $manager = User::factory()->create(['role' => User::ROLE_MANAGER]);
        $this->actingAs($manager)->delete(route('avis.censor', $avis), ['raison' => 'Contenu inapproprie'])->assertRedirect(route('jeux.show', $avis->jeu_id));
        $this->assertModelMissing($avis);
        $notification = $avis->user->notifications()->sole();
        $this->assertSame(\App\Notifications\AvisCensureNotification::class, $notification->type);
        $this->assertSame('Avis original', $notification->data['commentaire']);
        $this->assertSame('Contenu inapproprie', $notification->data['raison']);
        $this->assertSame($manager->name, $notification->data['user']);
        $this->assertSame($avis->jeu->nomJeu, $notification->data['nomJeu']);
        $this->assertNull($notification->read_at);
        $this->actingAs($avis->user)->get(route('account.show'))->assertOk();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_censure_refusee_ne_change_rien(): void
    {
        $avis = Avis::factory()->create(['commentaire' => 'Avis original']);
        $avant = $avis->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create(['role' => 'user']))->delete(route('avis.censor', $avis), ['raison' => 'Contenu inapproprie'])->assertForbidden();
        $this->assertSame($avant, $avis->fresh()->getRawOriginal());
        $this->actingAs(User::factory()->create(['role' => User::ROLE_MANAGER]))->delete(route('avis.censor', $avis), ['raison' => 'a'])->assertSessionHasErrors('raison');
        $this->assertSame($avant, $avis->fresh()->getRawOriginal());
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_invite_ne_peut_pas_censurer_un_avis(): void
    {
        $avis = Avis::factory()->create(['commentaire' => 'Avis original']);
        $avant = $avis->fresh()->getRawOriginal();
        // Sans authentification, une interdiction (403) ou une redirection
        // vers la connexion est acceptable, mais jamais une erreur 500.
        $response = $this->delete(route('avis.censor', $avis), ['raison' => 'Contenu inapproprie']);
        if ($response->getStatusCode() === 302) {
            $response->assertRedirect(route('login'));
        } else {
            $response->assertForbidden();
        }
        $this->assertSame($avant, $avis->fresh()->getRawOriginal());
        $this->assertDatabaseCount('notifications', 0);
    }
}
