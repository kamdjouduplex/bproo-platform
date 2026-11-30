@extends('layouts.app')

@section('title', 'Utilisateurs')

@section('content')
    <div class="page-head">
        <div>
            <h1>Utilisateurs</h1>
            <p class="lede">Trois rôles suffisent : administrateur, vente, production. Les droits sont vérifiés sur le serveur.</p>
        </div>
        <a class="btn" href="{{ route('users.create') }}">Nouvel utilisateur</a>
    </div>
    <section class="panel">
        <table>
            <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Actif</th><th></th></tr></thead>
            <tbody>
            @foreach ($users as $account)
                <tr>
                    <td>{{ $account->name }}</td>
                    <td>{{ $account->email }}</td>
                    <td>{{ $account->roleLabel() }}</td>
                    <td>{{ $account->is_active ? 'Oui' : 'Non' }}</td>
                    <td><a href="{{ route('users.edit', $account) }}">Modifier</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>
@endsection
