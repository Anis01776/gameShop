<?php

namespace App\Http\Controllers;

use App\Models\Boutique;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BoutiqueController extends Controller
{

    public function store(Request $request): RedirectResponse
    {
        $paniers = $request->user()->paniers()->with('jeu')->get();

        if ($paniers->isEmpty()) {
            return redirect()->route('panier.index')
                ->with('status', 'Le panier est vide');
        }

        if ($paniers->contains(fn($panier) => $panier->jeu?->published_at === null)) {
            return redirect()->route('panier.index')
                ->with('status', 'Un jeu n est plus dispo');
        }

        DB::transaction(function () use ($paniers) {
            foreach ($paniers as $panier) {
                Boutique::firstOrCreate([
                    'user_id' => $panier->user_id,
                    'jeu_id' => $panier->jeu_id,
                ]);

                $panier->delete();
            }
        });

        return redirect()->route('account.show')
            ->with('status', 'Jeux achetes');
    }
}
