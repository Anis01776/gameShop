<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthentificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_connexion_valide(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->get(route('login'))->assertOk();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('jeux.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_mauvais_mot_de_passe(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $avant = $user->fresh()->getRawOriginal();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame($avant, $user->fresh()->getRawOriginal());
    }

    public function test_connexion_invalide(): void
    {
        $this->post(route('login.store'), [])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_deconnexion(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))->post(route('logout'))
            ->assertRedirect(route('jeux.index'));
        $this->assertGuest();
    }

    public function test_invite_ne_peut_pas_acceder_au_compte_ni_se_deconnecter(): void
    {
        $this->get(route('account.show'))->assertRedirect(route('login'));
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_connexion_limitee_apres_six_tentatives(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('login.store'), ['email' => 'absent@example.test', 'password' => 'incorrect'])
                ->assertSessionHasErrors('email');
        }
        $this->post(route('login.store'), ['email' => 'absent@example.test', 'password' => 'incorrect'])
            ->assertStatus(429);
        $this->assertGuest();
    }
}
