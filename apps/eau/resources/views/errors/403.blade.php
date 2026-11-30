@extends('layouts.guest')

@section('title', 'Accès refusé')

@section('content')
    <section class="card login-card">
        <h1>Accès refusé</h1>
        <p class="lede">Votre rôle ne permet pas cette action.</p>
        <p style="margin-top: 16px;"><a href="{{ url('/') }}">Retour</a></p>
    </section>
@endsection
