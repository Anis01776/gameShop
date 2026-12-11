<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\JeuController;
use App\Http\Controllers\RechercheJeuxController;
use App\Http\Controllers\InscriptionController;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvisController;
use App\Http\Controllers\BoutiqueController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\PanierController;
use App\Http\Middleware\EnsureManager;
use App\Models\Avis;
use Illuminate\Foundation\Auth\EmailVerificationRequest;


Route::post('/lang', function (Request $request) {
    $data = $request->validate(['locale' => ['required', Rule::in(['fr', 'en'])],]);

    $request->session()->put('locale', $data['locale']);
    return back();
})->name('locale.update');
Route::get('/recherche/jeux', RechercheJeuxController::class)->name('recherche.jeux');

Route::get('/inscription', [InscriptionController::class, 'create'])
    ->middleware('guest')->name('register');
Route::post('/inscription', [InscriptionController::class, 'store'])
    ->middleware('guest')->name('register.store');

Route::get('/connexion', [AuthController::class, 'create'])
    ->middleware('guest')->name('login');
Route::post('/connexion', [AuthController::class, 'login'])
    ->middleware(['guest', 'throttle:6,1'])->name('login.store');
Route::post('/deconnexion', [AuthController::class, 'logout'])
    ->middleware('auth')->name('logout');

Route::get('/', [JeuController::class, 'index'])->name('home');
Route::get('/compte', [CompteController::class, 'show'])
    ->middleware('auth')->name('account.show');

Route::middleware(['auth', EnsureManager::class])->group(function () {
    Route::get('/administration', fn() => __('interface.administration'))
        ->name('admin.index');
});

Route::resource('jeux', JeuController::class)
    ->parameters(['jeux' => 'jeu'])
    ->middlewareFor(['create', 'edit', 'update', 'destroy'], ['auth', 'verified'])
    ->middlewareFor('store', ['auth', 'verified']);

Route::get('/email/verify', fn() => view('auth.verify-email'))
    ->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();
    return redirect()->route('jeux.index');
})->middleware(['auth', 'signed'])->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    $request->user()->sendEmailVerificationNotification();
    return back()->with('status', __('interface.link_resent'));
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::view('/app/{path?}', 'spa')
    ->where('path', ".*")
    ->name('spa');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/panier', [PanierController::class, 'index'])->name('panier.index');
    Route::post('/panier/{jeu}', [PanierController::class, 'store'])->name('panier.store');
    Route::delete('/panier/{panier}', [PanierController::class, 'destroy'])->name('panier.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/boutique/success', [BoutiqueController::class, 'success'])->name('boutique.success');
    Route::post('/boutique', [BoutiqueController::class, 'store'])->name('boutique.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/avis/{avis}', [AvisController::class, 'show'])->name('avis.show');
    Route::post('/jeu/{jeu}/avis', [AvisController::class, 'store'])->name('avis.store');
    Route::put('/avis/{avis}', [AvisController::class, 'update'])->name('avis.update');
    Route::delete('/avis/{avis}', [AvisController::class, 'destroy'])->name('avis.destroy');
});

Route::post('/stripe/webhook', [BoutiqueController::class, 'webhook'])->name('stripe.webhook');

Route::patch('/compte', [CompteController::class, 'update'])
    ->middleware(['auth', 'verified', 'throttle:6,1'])
    ->name('account.update');

Route::delete('/avis/{avis}/censure', [AvisController::class, 'censor'])
    ->name('avis.censor');
