@extends('layouts.app')

@section('title', 'Nouvelle production')

@section('content')
    <div class="page-head"><div><h1>Enregistrer une production</h1><p class="lede">Net = quantité produite − quantité rejetée ou perdue.</p></div></div>
    <form class="panel form-grid" method="POST" action="{{ route('production.store') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <label>Date
            <input type="date" name="production_date" value="{{ old('production_date', now()->toDateString()) }}" required>
        </label>
        <label>Produit
            <select name="product_id" required>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->name }} ({{ $product->unit }})</option>
                @endforeach
            </select>
        </label>
        <label>Référence (vide = automatique)
            <input name="reference" value="{{ old('reference') }}" placeholder="PROD-…">
        </label>
        <label>Quantité produite
            <input type="number" min="1" name="gross_quantity" value="{{ old('gross_quantity') }}" required>
        </label>
        <label>Quantité rejetée ou perdue
            <input type="number" min="0" name="rejected_quantity" value="{{ old('rejected_quantity', 0) }}">
        </label>
        <label>Coût des intrants ou emballages (optionnel)
            <input name="material_cost" value="{{ old('material_cost') }}" inputmode="decimal">
        </label>
        <label class="span-2">Notes
            <textarea name="notes">{{ old('notes') }}</textarea>
        </label>
        <div class="span-2 actions">
            <button type="submit">Confirmer et ajouter au stock</button>
            <a class="btn secondary" href="{{ route('production.index') }}">Annuler</a>
        </div>
    </form>
@endsection
