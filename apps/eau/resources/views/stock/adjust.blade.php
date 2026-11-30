@extends('layouts.app')

@section('title', 'Ajustement de stock')

@section('content')
    <div class="page-head"><div><h1>Ajustement de stock</h1><p class="lede">Casse, perte, péremption ou correction d'inventaire. Le motif est obligatoire.</p></div></div>
    @include('partials.catalog-tabs')
    <form class="panel form-grid" method="POST" action="{{ route('stock.adjust.store') }}" data-confirm="Confirmer cet ajustement de stock ?">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <label>Produit
            <select name="product_id" required>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} — {{ $product->stock_quantity }} {{ $product->unit }}</option>
                @endforeach
            </select>
        </label>
        <label>Sens
            <select name="direction" required>
                <option value="out">Sortie (perte, casse, périmé)</option>
                <option value="in">Entrée (correction d'inventaire)</option>
            </select>
        </label>
        <label>Quantité
            <input type="number" min="1" name="quantity" value="{{ old('quantity') }}" required>
        </label>
        <label>Date
            <input type="date" name="occurred_on" value="{{ old('occurred_on', now()->toDateString()) }}" required>
        </label>
        <label class="span-2">Motif
            <input name="reason" value="{{ old('reason') }}" required placeholder="Casse au chargement, inventaire du matin…">
        </label>
        <div class="span-2"><button type="submit">Enregistrer l'ajustement</button></div>
    </form>
@endsection
