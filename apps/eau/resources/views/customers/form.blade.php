@extends('layouts.app')

@section('title', $customer->exists ? 'Modifier le client' : 'Nouveau client')

@section('content')
    <div class="page-head"><div><h1>{{ $customer->exists ? 'Modifier le client' : 'Nouveau client' }}</h1></div></div>
    <form class="panel form-grid" method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}">
        @csrf
        @if ($customer->exists) @method('PUT') @endif
        <label>Nom
            <input name="name" value="{{ old('name', $customer->name) }}" required>
        </label>
        <label>Téléphone
            <input name="phone" value="{{ old('phone', $customer->phone) }}">
        </label>
        <label class="span-2">Adresse
            <input name="address" value="{{ old('address', $customer->address) }}">
        </label>
        <label>Catégorie
            <select name="category">
                <option value="">—</option>
                @foreach (\App\Models\ReferenceItem::choices('customer_category', $customer->category) as $category)
                    <option value="{{ $category->name }}" @selected(old('category', $customer->category) === $category->name)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Solde d'ouverture (ce que le client doit déjà)
            <input name="opening_balance" value="{{ old('opening_balance', $customer->opening_balance ?? '0') }}" inputmode="decimal" @disabled($customer->is_walk_in)>
        </label>
        <label>Date du solde d'ouverture
            <input type="date" name="opened_on" value="{{ old('opened_on', optional($customer->opened_on)->toDateString() ?? now()->toDateString()) }}" required>
        </label>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->exists ? $customer->is_active : true))> Client actif</label>
        <label class="span-2">Notes
            <textarea name="notes">{{ old('notes', $customer->notes) }}</textarea>
        </label>
        <div class="span-2 actions">
            <button type="submit">Enregistrer</button>
            <a class="btn secondary" href="{{ route('customers.index') }}">Annuler</a>
        </div>
    </form>
@endsection
