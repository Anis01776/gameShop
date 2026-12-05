<?php

namespace App\Http\Controllers;

use App\Models\Jeu;
use App\Models\Panier;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanierController extends Controller
{
    public function index(Request $request): View
    {
        return view(
            'panier.index',
            ['items' => $request->user()->paniers()->with('jeu')->get()]
        );
    }

    public function store(Request $request, Jeu $jeu): RedirectResponse
    {
        Panier::firstOrCreate(['user_id' => $request->user()->id, 'jeu_id' => $jeu->id]);

        return redirect()->route('panier.index')
            ->with('status', 'Jeu ajoute au panier');
    }

    public function destroy(Panier $panier): RedirectResponse
    {
        Gate::authorize('delete', $panier);
        $panier->delete();

        return redirect()->route('panier.index')
            ->with('status', 'Jeu retire du panier');
    }
}
