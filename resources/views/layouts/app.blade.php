<!doctype html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Jeux')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('scripts')
</head>

<body>
    <header class="navbar">
        <a class="logo" href="{{ route('home') }}">GameShop</a>

        <nav class="nav-links">
            <form class="lang-form" method="post" action="{{ route('locale.update') }}">
                @csrf
                <label for="locale">Langue</label>
                <select id="locale" name="locale">
                    <option value="fr" @selected(app()->getLocale() === 'fr')>Français</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>English</option>
                </select>
                <button type="submit" class="btn-secondaire">Changer langue</button>
            </form>

            @auth
            <a href="{{ route('account.show') }}">Mon compte</a>

            <a href="{{ route('panier.index') }}" class="panier-lien">
                <img src="{{ asset('images/panier.svg') }}" alt="Panier" width="24">
                <span>{{ auth()->user()->paniers()->count() }}</span>
            </a>

            <form class="inline-form" method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondaire">Se déconnecter</button>
            </form>
            @else
            <a href="{{ route('login') }}">Connexion</a>
            <a href="{{ route('register') }}" class="btn">Inscription</a>
            @endauth
        </nav>
    </header>

    <main>
        @yield('content')
    </main>
</body>

</html>