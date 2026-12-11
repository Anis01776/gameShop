<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class VerificationCourrielTest extends TestCase
{
    use RefreshDatabase;

    private function lien(User $user, bool $expire = false): string
    {
        return URL::temporarySignedRoute('verification.verify', $expire ? now()->subMinute() : now()->addMinutes(30), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
    }

    public function test_lien_signe_verifie_le_courriel(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'user']);
        $this->actingAs($user)->get($this->lien($user))->assertRedirect(route('jeux.index'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_lien_expire_ou_modifie_est_refuse(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'user']);
        $this->actingAs($user)->get($this->lien($user, true))->assertForbidden();
        $this->get($this->lien($user).'&modifie=1')->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_lien_appartenant_a_un_autre_utilisateur_est_refuse(): void
    {
        $user = User::factory()->unverified()->create(['role' => 'user']);
        $autre = User::factory()->unverified()->create(['role' => 'user']);
        $this->actingAs($autre)->get($this->lien($user))->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($autre->fresh()->email_verified_at);
    }

    public function test_renvoi_du_courriel_de_verification(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['role' => 'user']);
        $this->actingAs($user)->get(route('verification.notice'))->assertOk();
        $this->from(route('verification.notice'))->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'));
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_invite_ne_peut_pas_demander_une_verification(): void
    {
        Notification::fake();
        $this->post(route('verification.send'))->assertRedirect(route('login'));
        Notification::assertNothingSent();
    }
}
