<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnregistrerJeuRequest;
use App\Models\Jeu;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use Throwable;

class JeuController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $jeux = Jeu::query()
            ->whereNotNull('published_at')
            ->latest('published_at')
            ->paginate(10);
        return view('jeux.index', compact('jeux'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        Gate::authorize('create', Jeu::class);
        return view('jeux.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(EnregistrerJeuRequest $request): RedirectResponse
    {
        Gate::authorize('create', Jeu::class);
        $data = $request->safe()->except('image');
        $path = $request->file('image')?->store('jeux', 'public');

        try {
            $jeu = Jeu::create([...$data, 'image_path' => $path, 'published_at' => now(),]);
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        return redirect()->route('jeux.show', $jeu)
            ->with('status', __('interface.game_created'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Jeu $jeu): View
    {
        abort_if($jeu->published_at === null, 404);
        $user = $request->user();

        return view('jeux.show', [
            'jeu' => $jeu->load('avis.user'),
            'panier' => $user?->paniers()->where('jeu_id', $jeu->id)->exists() ?? false,
            'boutique' => $user?->boutiques()->where('jeu_id', $jeu->id)->exists() ?? false,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Jeu $jeu): View
    {
        Gate::authorize('update', $jeu);
        return view('jeux.edit', compact('jeu'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(EnregistrerJeuRequest $request, Jeu $jeu): RedirectResponse
    {
        Gate::authorize('update', $jeu);
        $data = $request->safe()->except('image');
        $newPath = $request->file('image')?->store('jeux', 'public');
        $oldPath = $jeu->image_path;

        try {
            $jeu->update([...$data, ...($newPath ? ['image_path' => $newPath] : [])]);
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()->route('jeux.show', $jeu)
            ->with('status', __('interface.game_updated'));
    }

    /**
     * Remove the specified resource from storage.
     */

    public function destroy(Jeu $jeu): RedirectResponse
    {
        Gate::authorize('delete', $jeu);

        $imagePath = $jeu->image_path;
        $jeu->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()->route('jeux.index')
            ->with('status', __('interface.game_deleted'));
    }
}
