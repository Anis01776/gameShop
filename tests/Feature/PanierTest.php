<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Jeu;
use App\Models\Panier;
use App\Models\Boutique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanierTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajout_sans_doublon_et_retrait(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $this->actingAs($user);
        $this->post(route('panier.store', $jeu))->assertRedirect(route('panier.index'));
        $this->post(route('panier.store', $jeu))->assertRedirect(route('panier.index'));
        $this->assertDatabaseCount('paniers', 1);
        $item = Panier::firstOrFail();
        $this->assertEquals($user->id, $item->user_id);
        $this->assertEquals($jeu->id, $item->jeu_id);
        $this->get(route('panier.index'))->assertOk()->assertViewHas('items', fn ($items) => $items->contains($item));
        $this->delete(route('panier.destroy', $item))->assertRedirect(route('panier.index'));
        $this->assertModelMissing($item);
    }

    public function test_ajouts_refuses(): void
    {
        $jeu = Jeu::factory()->create();
        $cache = Jeu::factory()->nonPublie()->create();
        $this->post(route('panier.store', $jeu))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->unverified()->create(['role' => 'user']))->post(route('panier.store', $jeu))->assertRedirect(route('verification.notice'));
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->post(route('panier.store', $cache))->assertNotFound();
        $this->post(route('panier.store', 999999))->assertNotFound();
        Boutique::create(['user_id' => $user->id, 'jeu_id' => $jeu->id]);
        $this->post(route('panier.store', $jeu))->assertRedirect(route('account.show'));
        $this->assertDatabaseCount('paniers', 0);
    }

    public function test_panier_autrui_protege(): void
    {
        $item = Panier::create(['user_id' => User::factory()->create(['role' => 'user'])->id, 'jeu_id' => Jeu::factory()->create()->id]);
        $this->actingAs(User::factory()->create(['role' => 'user']));
        $this->get(route('panier.index'))->assertOk()->assertViewHas('items', fn ($items) => $items->isEmpty());
        $this->delete(route('panier.destroy', $item))->assertForbidden();
        $this->assertDatabaseHas('paniers', $item->getRawOriginal());
        $this->delete(route('panier.destroy', 999999))->assertNotFound();
    }

}
