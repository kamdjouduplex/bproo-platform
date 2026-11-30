<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Guide') — Bproo Eau</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="public-bar">
        <a class="brand" href="{{ route('guide') }}">
            <span class="brand-mark">Eau</span>
            <strong>Bproo Eau</strong>
        </a>
        <nav class="public-links">
            <a href="{{ route('guide') }}">Guide</a>
            <a class="btn" href="{{ route('login') }}">Connexion</a>
        </nav>
    </header>
    <main class="public-main">
        @yield('content')
    </main>
</body>
</html>
