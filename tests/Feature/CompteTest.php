<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Jeu;
use App\Models\Boutique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompteTest extends TestCase
{
    use RefreshDatabase;

    public function test_compte_affiche_sa_bibliotheque(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $item = Boutique::create(['user_id' => $user->id, 'jeu_id' => Jeu::factory()->create()->id]);
        Boutique::create(['user_id' => User::factory()->create(['role' => 'user'])->id, 'jeu_id' => Jeu::factory()->create()->id]);
        $this->get(route('account.show'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('account.show'))->assertOk()->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->contains($item));
    }

    public function test_changement_nom_avec_mot_de_passe(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user)->patch(route('account.update'), ['name' => 'Nouveau nom', 'password' => 'password'])->assertRedirect(route('account.show'));
        $this->assertSame('Nouveau nom', $user->fresh()->name);
    }

    public function test_changement_refuse_conserve_compte(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $autre = User::factory()->create(['role' => 'user']);
        $avant = $user->fresh()->getRawOriginal();
        $this->actingAs($user)->patch(route('account.update'), ['name' => 'Nouveau nom', 'password' => 'incorrect'])->assertSessionHasErrors('password');
        $this->assertSame($avant, $user->fresh()->getRawOriginal());
        $this->patch(route('account.update'), ['name' => $autre->name, 'password' => 'password'])->assertSessionHasErrors('name');
        $this->assertSame($avant, $user->fresh()->getRawOriginal());
    }

    public function test_modification_compte_refusee_sans_authentification_ou_verification(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'user']);
        $avant = $user->fresh()->getRawOriginal();
        $data = ['name' => 'Nouveau nom', 'password' => 'password'];
        $this->patch(route('account.update'), $data)->assertRedirect(route('login'));
        $this->actingAs($user)->patch(route('account.update'), $data)
            ->assertRedirect(route('verification.notice'));
        $this->assertSame($avant, $user->fresh()->getRawOriginal());
    }
}
