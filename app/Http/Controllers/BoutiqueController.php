<?php

namespace App\Http\Controllers;

use App\Models\Boutique;
use App\Models\Panier;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Checkout\Session;
use Stripe\Exception\SignatureVerificationException;
use Stripe\StripeClient;
use Stripe\Webhook;

class BoutiqueController extends Controller
{

    public function store(Request $request): RedirectResponse
    {
        $paniers = $request->user()->paniers()->with('jeu')->get();

        if ($paniers->isEmpty()) {
            return redirect()->route('panier.index')
                ->with('status', __('interface.empty_cart'));
        }

        if ($paniers->contains(fn($panier) => $panier->jeu?->published_at === null)) {
            return redirect()->route('panier.index')
                ->with('status', __('interface.game_unavailable'));
        }

        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $request->user()->email,
            'line_items' => $paniers->map(fn($panier) => [
                'price_data' => [
                    'currency' => 'cad',
                    'product_data' => ['name' => $panier->jeu->nomJeu],
                    'unit_amount' => (int) round($panier->jeu->prix * (100 - $panier->jeu->reduction)),
                ],
                'quantity' => 1,
            ])->values()->all(),
            'metadata' => [
                'user_id' => $request->user()->id,
                'jeu_ids' => $paniers->pluck('jeu_id')->implode(','),
            ],
            'success_url' => route('boutique.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('panier.index'),
        ]);

        return redirect()->away($session->url);
    }

    public function success(Request $request): RedirectResponse
    {
        $id = $request->query('session_id');
        abort_unless(is_string($id) && $id !== '', 404);

        $session = $this->stripe()->checkout->sessions->retrieve($id);
        abort_unless((int) $session->metadata->user_id === $request->user()->id, 403);

        if (! $this->livrer($session)) {
            return redirect()->route('panier.index');
        }

        return redirect()->route('account.show')
            ->with('status', __('interface.games_purchased'));
    }

    public function webhook(Request $request): Response
    {
        
        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                (string) config('services.stripe.webhook_secret')
            );
        } catch (SignatureVerificationException | \UnexpectedValueException $e) {
            return response('Signature invalide', 400);
        }

        if (in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'])) {
            $this->livrer($event->data->object);
        }

        return response('OK');
    }

    private function livrer(Session $session): bool
    {
        if (! in_array($session->payment_status, ['paid', 'no_payment_required'])) {
            return false;
        }

        $userId = (int) $session->metadata->user_id;
        $jeuIds = explode(',', $session->metadata->jeu_ids);

        DB::transaction(function () use ($userId, $jeuIds) {
            foreach ($jeuIds as $jeuId) {
                Boutique::firstOrCreate(['user_id' => $userId, 'jeu_id' => $jeuId]);
            }
            Panier::where('user_id', $userId)->whereIn('jeu_id', $jeuIds)->delete();
        });

        return true;
    }

    private function stripe(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }
}
