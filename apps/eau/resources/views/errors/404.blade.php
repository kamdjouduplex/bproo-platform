@extends('layouts.guest')

@section('title', 'Page introuvable')

@section('content')
    <section class="card login-card">
        <h1>Page introuvable</h1>
        <p class="lede">Cette adresse ne correspond à aucun écran.</p>
        <p style="margin-top: 16px;"><a href="{{ url('/') }}">Retour</a></p>
    </section>
@endsection
