<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('interface.games'))</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('scripts')
</head>

<body>
    <header class="navbar">
        <a class="logo" href="{{ route('home') }}">GameShop</a>

        <nav class="nav-links">
            <form class="lang-form" method="post" action="{{ route('locale.update') }}">
                @csrf
                <label for="locale">{{ __('interface.language') }}</label>
                <select id="locale" name="locale">
                    <option value="fr" @selected(app()->getLocale() === 'fr')>Français</option>
                    <option value="en" @selected(app()->getLocale() === 'en')>English</option>
                </select>
                <button type="submit" class="btn-secondaire">{{ __('interface.change_language') }}</button>
            </form>

            @auth
            <a href="{{ route('account.show') }}">
                {{ __('interface.account') }}

                @if (auth()->user()->unreadNotifications()->exists())
                ({{ auth()->user()->unreadNotifications()->count() }})
                @endif
            </a>

            <a href="{{ route('panier.index') }}" class="panier-lien">
                <img src="{{ asset('images/panier.svg') }}" alt="{{ __('interface.cart') }}" width="24">
                <span>{{ auth()->user()->paniers()->count() }}</span>
            </a>

            <form class="inline-form" method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-secondaire">{{ __('interface.logout') }}</button>
            </form>
            @else
            <a href="{{ route('login') }}">{{ __('interface.login') }}</a>
            <a href="{{ route('register') }}" class="btn">{{ __('interface.register') }}</a>
            @endauth
        </nav>
    </header>

    <main>
        @if (session('status'))
        <p class="flash" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
    <dialog id="modal-confirm">
        <p id="modal-message"></p>
        <form method="dialog">
            <button value="non" autofocus>{{ __('interface.cancel') }}</button>
            <button value="oui" class="btn-danger">{{ __('interface.delete') }}</button>
        </form>
    </dialog>

    <script>
        const modal = document.getElementById('modal-confirm');

        document.querySelectorAll('form[data-confirm]').forEach(form => {
            form.addEventListener('submit', event => {
                event.preventDefault();
                document.getElementById('modal-message').textContent = form.dataset.confirm;
                modal.returnValue = '';
                modal.onclose = () => modal.returnValue === 'oui' && form.submit();
                modal.showModal();
            });
        });
    </script>
</body>

</html>