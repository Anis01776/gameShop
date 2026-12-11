<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;

class CompteController extends Controller
{
    public function show(Request $request): View
    {
        $request->user()->unreadNotifications()
            ->where('type', \App\Notifications\AvisCensureNotification::class)
            ->update(['read_at' => now()]);

        return view('account.show', [
            'user' => $request->user(),
            'avis' => $request->user()->avis()->latest()->get(),
            'items' => $request->user()->boutiques()->with('jeu')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                Rule::unique('users', 'name')->ignore($request->user()->id)
            ],
            'password' => ['required', 'current_password'],
        ]);

        $request->user()->update([
            'name' => $validated['name'],
        ]);

        return redirect()->route('account.show')
            ->with('status', __('interface.name_updated'));
    }
}
