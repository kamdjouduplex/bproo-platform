@extends('layouts.app')

@section('title', 'Stock initial')

@section('content')
    <div class="page-head"><div><h1>Stock initial</h1><p class="lede">Une seule saisie par produit. Ensuite, corrigez par un ajustement motivé.</p></div></div>
    @include('partials.catalog-tabs')
    <form class="panel form-grid" method="POST" action="{{ route('stock.opening.store') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <label>Produit
            <select name="product_id" required>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} — stock {{ $product->stock_quantity }}</option>
                @endforeach
            </select>
        </label>
        <label>Quantité
            <input type="number" min="1" name="quantity" value="{{ old('quantity') }}" required>
        </label>
        <label>Date
            <input type="date" name="occurred_on" value="{{ old('occurred_on', now()->toDateString()) }}" required>
        </label>
        <label>Motif
            <input name="reason" value="{{ old('reason', 'Stock initial') }}">
        </label>
        <div class="span-2"><button type="submit">Enregistrer le stock initial</button></div>
    </form>
@endsection
