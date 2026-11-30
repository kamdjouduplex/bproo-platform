@extends('layouts.guest')

@section('title', 'Session expirée')

@section('content')
    <section class="card login-card">
        <h1>Session expirée</h1>
        <p class="lede">Rechargez la page puis renvoyez le formulaire. Rien n'a été enregistré en double.</p>
        <p style="margin-top: 16px;"><a href="{{ url('/') }}">Retour</a></p>
    </section>
@endsection
