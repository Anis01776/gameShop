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

        abort_if($jeu->published_at === null, 404);
        $user = $request->user();

        if ($user->boutiques()->where('jeu_id', $jeu->id)->exists()) {
            return redirect()->route('account.show')
                ->with('status', __('interface.already_owned'));
        }

        Panier::firstOrCreate(['user_id' => $user->id, 'jeu_id' => $jeu->id]);

        return redirect()->route('panier.index')
            ->with('status', __('interface.added_to_cart'));
    }

    public function destroy(Panier $panier): RedirectResponse
    {
        Gate::authorize('delete', $panier);
        $panier->delete();

        return redirect()->route('panier.index')
            ->with('status', __('interface.removed_from_cart'));
    }
}
