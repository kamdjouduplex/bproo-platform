@extends('layouts.app')

@section('title', $account->exists ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur')

@section('content')
    <div class="page-head"><div><h1>{{ $account->exists ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur' }}</h1></div></div>
    <form class="panel form-grid" method="POST" action="{{ $account->exists ? route('users.update', $account) : route('users.store') }}">
        @csrf
        @if ($account->exists) @method('PUT') @endif
        <label>Nom <input name="name" value="{{ old('name', $account->name) }}" required></label>
        <label>E-mail <input type="email" name="email" value="{{ old('email', $account->email) }}" required></label>
        <label>Rôle
            <select name="role" required>
                @foreach (config('eau.roles') as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $account->role) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Mot de passe {{ $account->exists ? '(laisser vide pour ne pas changer)' : '' }}
            <input type="password" name="password" {{ $account->exists ? '' : 'required' }}>
        </label>
        <label>Confirmation
            <input type="password" name="password_confirmation">
        </label>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->exists ? $account->is_active : true))> Compte actif</label>
        <div class="span-2 actions">
            <button type="submit">Enregistrer</button>
            <a class="btn secondary" href="{{ route('users.index') }}">Annuler</a>
        </div>
    </form>
@endsection
