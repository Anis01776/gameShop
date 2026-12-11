<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnregistrerAvisRequest;
use App\Models\Avis;
use App\Models\Jeu;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\CensurerAvisRequest;
use App\Notifications\AvisCensureNotification;
use Illuminate\Support\Facades\DB;

class AvisController extends Controller
{
    public function store(EnregistrerAvisRequest $request, Jeu $jeu): RedirectResponse
    {
        Gate::authorize('create', [Avis::class, $jeu]);

        $jeu->avis()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('jeux.show', $jeu)
            ->with('status', __('interface.review_created'));
    }

    public function update(EnregistrerAvisRequest $request, Avis $avis): RedirectResponse
    {
        Gate::authorize('update', $avis);

        $avis->update($request->validated());

        return redirect()->route('jeux.show', $avis->jeu_id)
            ->with('status', __('interface.review_updated'));
    }

    public function destroy(Avis $avis): RedirectResponse
    {
        Gate::authorize('delete', $avis);
        $avis->delete();

        return redirect()->route('jeux.show', $avis->jeu_id)
            ->with('status', __('interface.review_deleted'));
    }

    public function show(Avis $avis): RedirectResponse
    {
        return redirect()->to(
            route('jeux.show', $avis->jeu_id) . '#avis-' . $avis->id
        );
    }

    public function censor(
        CensurerAvisRequest $request,
        Avis $avis
    ): RedirectResponse {
        $jeuId = $avis->jeu_id;

        DB::transaction(function () use ($request, $avis) {

            $avis->user->notify(
                new AvisCensureNotification(
                    $avis->jeu->nomJeu,
                    $avis->commentaire,
                    $request->validated('raison'),
                    $request->user()->name
                )
            );

            $avis->delete();
        });

        return redirect()
            ->route('jeux.show', $jeuId)
            ->with('status', __('interface.review_censored'));
    }
}
