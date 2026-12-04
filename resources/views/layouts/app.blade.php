<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CourtSync')</title>
    <!-- Le futur fichier CSS -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header>
    <!-- Logo à gauche -->
    <a href="{{ url('/') }}" class="logo">
        Court<span>Sync</span>
    </a>

    <!-- Navigation et boutons à droite -->
    <nav class="nav-container">
        <a href="{{ url('/') }}" class="{{ Request::is('/') ? 'active' : '' }}">Accueil</a>
        <a href="{{ route('terrains.index') }}" class="{{ Request::is('terrains*') ? 'active' : '' }}">Terrains</a>
        <a href="{{ url('/recits') }}" class="{{ Request::is('recits*') ? 'active' : '' }}">Récits</a>
        
        @auth
            <a href="{{ route('account.show') }}" class="{{ Request::is('compte*') ? 'active' : '' }}">Mon compte</a>
            
            @if (auth()->user()?->role === \App\Models\User::ROLE_ADMIN)
                <a href="{{ route('admin.index') }}" class="btn-admin {{ Request::is('administration*') ? 'active' : '' }}">Administration</a>
            @endif

            <form method="post" action="{{ route('logout') }}" style="margin: 0; display: inline;">
                @csrf
                <button type="submit" class="btn-logout">Déconnexion</button>
            </form>
        @else
            <a href="{{ route('login') }}">Connexion</a>
            <a href="{{ route('register') }}" class="btn-register">S'inscrire</a>
        @endauth

        <!-- Sélecteur de langue -->
        <div class="lang-selector">
            <label for="lang-select" style="display:inline; margin-right:5px; font-size:0.85em;">Langue :</label>
            <select id="lang-select" onchange="location = this.value;" style="width:auto; padding:3px 5px; display:inline;">
                <option value="{{ url('/langue/fr') }}" {{ app()->getLocale() == 'fr' ? 'selected' : '' }}>FR</option>
                <option value="{{ url('/langue/en') }}" {{ app()->getLocale() == 'en' ? 'selected' : '' }}>EN</option>
            </select>
        </div>
    </nav>
</header>

    <main>
        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>