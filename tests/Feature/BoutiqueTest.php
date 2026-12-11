<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Jeu;
use App\Models\Panier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;

class BoutiqueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.stripe.secret' => 'sk_test_local']);
        // Tout appel inattendu à Stripe doit échouer, jamais partir sur Internet.
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->never())->method('request');
        ApiRequestor::setHttpClient($client);
    }

    protected function tearDown(): void
    {
        ApiRequestor::setHttpClient(CurlClient::instance());
        parent::tearDown();
    }

    private function simulerSession(User $user, Jeu $jeu, string $status): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('request')
            ->with('get', 'https://api.stripe.com/v1/checkout/sessions/cs_test')
            ->willReturn([json_encode([
                'id' => 'cs_test',
                'object' => 'checkout.session',
                'payment_status' => $status,
                'metadata' => ['user_id' => (string) $user->id, 'jeu_ids' => (string) $jeu->id],
            ], JSON_THROW_ON_ERROR), 200, []]);
        ApiRequestor::setHttpClient($client);
    }

    public function test_checkout_transmet_le_prix_reduit_et_redirige_vers_stripe(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create([
            'nomJeu' => 'Jeu paiement', 'prix' => 80, 'reduction' => 25,
            'date_limite_reduction' => today()->addDay(),
        ]);
        $item = $user->paniers()->create(['jeu_id' => $jeu->id]);
        $client = $this->createMock(ClientInterface::class);
        $client->expects($this->once())->method('request')
            ->with('post', 'https://api.stripe.com/v1/checkout/sessions', $this->anything(),
                $this->callback(function ($params) use ($user, $jeu) {
                    $this->assertSame('payment', $params['mode']);
                    $this->assertSame($user->email, $params['customer_email']);
                    $this->assertCount(1, $params['line_items']);
                    $this->assertSame('cad', $params['line_items'][0]['price_data']['currency']);
                    $this->assertSame($jeu->nomJeu, $params['line_items'][0]['price_data']['product_data']['name']);
                    $this->assertEquals(6000, $params['line_items'][0]['price_data']['unit_amount']);
                    $this->assertEquals(1, $params['line_items'][0]['quantity']);
                    $this->assertEquals($user->id, $params['metadata']['user_id']);
                    $this->assertSame((string) $jeu->id, $params['metadata']['jeu_ids']);
                    $this->assertSame(route('boutique.success').'?session_id={CHECKOUT_SESSION_ID}', $params['success_url']);
                    $this->assertSame(route('panier.index'), $params['cancel_url']);
                    return true;
                }))
            ->willReturn([json_encode([
                'id' => 'cs_test', 'object' => 'checkout.session',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test',
            ], JSON_THROW_ON_ERROR), 200, []]);
        ApiRequestor::setHttpClient($client);

        $this->actingAs($user)->post(route('boutique.store'))
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test');
        $this->assertDatabaseCount('boutiques', 0);
        $this->assertModelExists($item);
    }

    public function test_retour_stripe_paye_livre_le_jeu(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $item = $user->paniers()->create(['jeu_id' => $jeu->id]);
        $this->simulerSession($user, $jeu, 'paid');
        $this->actingAs($user)->get(route('boutique.success', ['session_id' => 'cs_test']))
            ->assertRedirect(route('account.show'));
        $this->assertDatabaseHas('boutiques', ['user_id' => $user->id, 'jeu_id' => $jeu->id]);
        $this->assertModelMissing($item);
    }

    public function test_retour_stripe_non_paye_conserve_le_panier(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $item = $user->paniers()->create(['jeu_id' => $jeu->id]);
        $this->simulerSession($user, $jeu, 'unpaid');
        $this->actingAs($user)->get(route('boutique.success', ['session_id' => 'cs_test']))
            ->assertRedirect(route('panier.index'));
        $this->assertDatabaseCount('boutiques', 0);
        $this->assertModelExists($item);
    }

    public function test_retour_stripe_d_autrui_est_interdit(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $autre = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $item = $owner->paniers()->create(['jeu_id' => $jeu->id]);
        $this->simulerSession($owner, $jeu, 'paid');
        $this->actingAs($autre)->get(route('boutique.success', ['session_id' => 'cs_test']))
            ->assertForbidden();
        $this->assertDatabaseCount('boutiques', 0);
        $this->assertModelExists($item);
    }

    private function webhook(User $user, Jeu $jeu, string $status, bool $valid = true): void
    {
        $secret = 'whsec_test_local';
        config(['services.stripe.webhook_secret' => $secret]);
        $payload = json_encode(['id' => 'evt_test', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_test', 'object' => 'checkout.session', 'payment_status' => $status, 'metadata' => ['user_id' => (string) $user->id, 'jeu_ids' => (string) $jeu->id]]]], JSON_THROW_ON_ERROR);
        $time = time();
        $signature = hash_hmac('sha256', $time.'.'.$payload, $valid ? $secret : 'incorrect');
        $this->call('POST', route('stripe.webhook'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t=$time,v1=$signature"], $payload)->assertStatus($valid ? 200 : 400);
    }

    public function test_webhook_paye_livre_une_seule_fois(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $item = Panier::create(['user_id' => $user->id, 'jeu_id' => $jeu->id]);
        $autre = Panier::create(['user_id' => User::factory()->create(['role' => 'user'])->id, 'jeu_id' => $jeu->id]);
        $this->webhook($user, $jeu, 'paid');
        $this->webhook($user, $jeu, 'paid');
        $this->assertDatabaseCount('boutiques', 1);
        $this->assertDatabaseHas('boutiques', ['user_id' => $user->id, 'jeu_id' => $jeu->id]);
        $this->assertModelMissing($item);
        $this->assertModelExists($autre);
    }

    public function test_webhook_non_paye_ou_signature_invalide_ne_livre_pas(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $jeu = Jeu::factory()->create();
        $item = Panier::create(['user_id' => $user->id, 'jeu_id' => $jeu->id]);
        $this->webhook($user, $jeu, 'unpaid');
        $this->assertDatabaseCount('boutiques', 0);
        $this->assertModelExists($item);
        $this->webhook($user, $jeu, 'paid', false);
        $this->assertDatabaseCount('boutiques', 0);
        $this->assertModelExists($item);
    }

    public function test_checkout_refuse_panier_vide_ou_jeu_indisponible(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->post(route('boutique.store'))->assertRedirect(route('login'));
        $this->actingAs($user)->post(route('boutique.store'))->assertRedirect(route('panier.index'));
        $item = Panier::create(['user_id' => $user->id, 'jeu_id' => Jeu::factory()->nonPublie()->create()->id]);
        $this->post(route('boutique.store'))->assertRedirect(route('panier.index'));
        $this->assertDatabaseCount('boutiques', 0);
        $this->assertModelExists($item);
        $this->get(route('boutique.success'))->assertNotFound();
    }

}
