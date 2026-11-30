@extends('layouts.guest')

@section('title', 'Connexion')

@section('content')
    <form class="card login-card" method="POST" action="{{ route('login') }}">
        @csrf
        <div class="brand" style="margin-bottom: 18px;">
            <div class="brand-mark">Eau</div>
            <div>
                <strong>Bproo Eau</strong>
                <small style="color: var(--muted);">Gestion de production et de vente</small>
            </div>
        </div>
        <h1>Connexion</h1>
        <p class="lede" style="margin-bottom: 16px;">Accès réservé à l'équipe de l'unité de production.</p>
        @include('partials.flash')
        <div class="stack">
            <label>E-mail
                <input type="email" name="email" value="{{ old('email') }}" required autofocus>
            </label>
            <label>Mot de passe
                <input type="password" name="password" required>
            </label>
            <label class="check"><input type="checkbox" name="remember" value="1"> Rester connecté</label>
            <button type="submit">Entrer</button>
        </div>
        <p class="muted" style="margin-top: 14px;"><a href="{{ route('guide') }}">Guide d'utilisation</a></p>
        @if (app()->environment('local'))
            <p class="muted" style="margin-top: 14px;">Installation locale : admin@eau.local / Admin#2026 — à changer ensuite.</p>
        @endif
    </form>
@endsection
