<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_connexion_cree_token(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk()->assertJsonStructure(['token']);
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertEquals($user->id, $user->tokens()->sole()->tokenable_id);
        $this->assertEqualsWithDelta(now()->addDay()->timestamp, $user->tokens()->sole()->expires_at->timestamp, 5);
    }

    public function test_identifiants_invalides(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'incorrect'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_token_authentifie_et_peut_etre_revoque(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $token = $user->createToken('api', ['*'], now()->addDay());
        $this->withToken($token->plainTextToken)->getJson('/api/me')->assertOk()->assertJsonPath('user.name', $user->name);
        $this->postJson('/api/logout')->assertNoContent();
        $this->assertModelMissing($token->accessToken);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/me')->assertUnauthorized();
    }

    public function test_token_expire_refuse(): void
    {
        $token = User::factory()->create(['role' => 'user'])->createToken('api', ['*'], now()->subMinute());
        $this->withToken($token->plainTextToken)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_donnees_de_connexion_api_invalides(): void
    {
        $this->postJson('/api/login', ['email' => 'invalide'])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invite_ne_peut_pas_consulter_ou_revoquer_un_token(): void
    {
        $token = User::factory()->create(['role' => 'user'])->createToken('api', ['*'], now()->addDay());
        $this->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
        $this->assertModelExists($token->accessToken);
    }
}
