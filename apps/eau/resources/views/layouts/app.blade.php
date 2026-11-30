<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Tableau de bord') — {{ $companyName ?? 'Bproo Eau' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
@php
    $user = auth()->user();
    $defaultPassword = $user
        && $user->email === 'admin@eau.local'
        && \Illuminate\Support\Facades\Hash::check('Admin#2026', $user->password);
@endphp
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-mark">Eau</div>
            <div>
                <strong>{{ $companyName ?? 'Bproo Eau' }}</strong>
                <small>Production et vente</small>
            </div>
        </div>
        <nav class="nav">
            <a class="{{ request()->is('/') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">Tableau de bord</a>
            @if ($user->canAccess('sales'))
                <a class="{{ request()->is('ventes*') ? 'is-active' : '' }}" href="{{ route('sales.index') }}">Ventes</a>
            @endif
            @if ($user->canAccess('production'))
                <a class="{{ request()->is('production*') ? 'is-active' : '' }}" href="{{ route('production.index') }}">Production</a>
            @endif
            <a class="{{ request()->is('produits*', 'stock*') ? 'is-active' : '' }}" href="{{ route('products.index') }}">
                Produits et stock
                @if (($lowStockCount ?? 0) > 0)<span class="badge">{{ $lowStockCount }}</span>@endif
            </a>
            @if ($user->canAccess('customers'))
                <a class="{{ request()->is('clients*') ? 'is-active' : '' }}" href="{{ route('customers.index') }}">Clients</a>
            @endif
            @if ($user->canAccess('payments'))
                <a class="{{ request()->is('paiements*') ? 'is-active' : '' }}" href="{{ route('payments.index') }}">Paiements</a>
            @endif
            @if ($user->canAccess('expenses'))
                <a class="{{ request()->is('depenses*') ? 'is-active' : '' }}" href="{{ route('expenses.index') }}">Dépenses</a>
            @endif
            <a class="{{ request()->is('rapports*') ? 'is-active' : '' }}" href="{{ route('reports.index') }}">Rapports</a>
            @if ($user->canAccess('settings'))
                <a class="{{ request()->is('referentiels*') ? 'is-active' : '' }}" href="{{ route('references.index') }}">Référentiels</a>
                <a class="{{ request()->is('parametres*', 'utilisateurs*') ? 'is-active' : '' }}" href="{{ route('settings.edit') }}">Paramètres</a>
            @endif
            <a class="{{ request()->routeIs('guide') ? 'is-active' : '' }}" href="{{ route('guide') }}">Guide</a>
        </nav>
        <div class="sidebar-user">
            <strong>{{ $user->name }}</strong>
            <div class="muted">{{ $user->roleLabel() }}</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="ghost" type="submit">Déconnexion</button>
            </form>
        </div>
    </aside>
    <main class="main">
        <div class="topbar">
            <button class="menu-btn" type="button" data-nav-toggle>Menu</button>
            <strong>{{ $companyName ?? 'Bproo Eau' }}</strong>
            <a class="guide-link" href="{{ route('guide') }}">Guide</a>
        </div>
        @if ($defaultPassword)
            <div class="alert alert-warn">Le mot de passe administrateur est encore celui d'origine. Changez-le dans Utilisateurs avant de mettre l'application en service.</div>
        @endif
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
