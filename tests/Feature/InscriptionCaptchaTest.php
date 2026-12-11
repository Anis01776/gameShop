<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class InscriptionCaptchaTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $modifications = []): array
    {
        return array_replace([
            'name' => 'Joueur Test', 'email' => 'joueur@example.test',
            'email_confirmation' => 'joueur@example.test',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
            'g-recaptcha-response' => 'jeton-test',
        ], $modifications);
    }

    private function captcha(bool $success, int $status = 200): void
    {
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::response(['success' => $success], $status)]);
    }

    public function test_inscription_valide_cree_un_membre_et_envoie_la_verification(): void
    {
        Notification::fake();
        config(['services.recaptcha.secret_key' => 'secret-captcha-test']);
        $this->captcha(true);
        $this->post(route('register.store'), $this->donnees(['role' => 'manager']))
            ->assertRedirect(route('jeux.index'));
        $user = User::where('email', 'joueur@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
        $this->assertDatabaseCount('users', 1);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret123', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);
        Http::assertSent(fn ($request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
            && $request['response'] === 'jeton-test'
            && $request['secret'] === 'secret-captcha-test');
    }

    public function test_captcha_refuse_ne_cree_pas_de_compte(): void
    {
        $this->captcha(false);
        $this->post(route('register.store'), $this->donnees())->assertSessionHasErrors('g-recaptcha-response');
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_service_captcha_en_erreur_ne_cree_pas_de_compte(): void
    {
        $this->captcha(true, 503);
        $this->post(route('register.store'), $this->donnees())->assertSessionHasErrors('g-recaptcha-response');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_captcha_inaccessible_ne_cree_pas_de_compte(): void
    {
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::failedConnection()]);
        $this->post(route('register.store'), $this->donnees())->assertSessionHasErrors('g-recaptcha-response');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_donnees_invalides_sont_refusees_avant_le_captcha(): void
    {
        Http::fake();
        $this->post(route('register.store'), $this->donnees([
            'name' => '', 'email' => 'invalide', 'password' => '123',
        ]))->assertSessionHasErrors(['name', 'email', 'password']);
        Http::assertNothingSent();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_nom_et_courriel_deja_utilises_sont_refuses(): void
    {
        $user = User::factory()->create(['name' => 'Joueur Test', 'email' => 'joueur@example.test']);
        $avant = $user->fresh()->getRawOriginal();
        Http::fake();
        $this->post(route('register.store'), $this->donnees())->assertSessionHasErrors(['name', 'email']);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame($avant, $user->fresh()->getRawOriginal());
        Http::assertNothingSent();
    }

    public function test_jeton_captcha_obligatoire(): void
    {
        Http::fake();
        $this->post(route('register.store'), $this->donnees(['g-recaptcha-response' => '']))
            ->assertSessionHasErrors('g-recaptcha-response');
        $this->assertDatabaseCount('users', 0);
        Http::assertNothingSent();
    }
}
