@extends('layouts.app')

@section('title', 'Stock')

@section('content')
    <div class="page-head">
        <div>
            <h1>Mouvements de stock</h1>
            <p class="lede">Chaque entrée et sortie est datée, justifiée et rattachée à son auteur.</p>
        </div>
    </div>
    @include('partials.catalog-tabs')
    <form class="filters" method="GET">
        <label>Produit
            <select name="produit">
                <option value="">Tous</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(request('produit') == $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Type
            <select name="type">
                <option value="">Tous</option>
                @foreach (config('eau.movement_types') as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Filtrer</button>
    </form>
    <section class="panel">
        @if ($movements->isEmpty())
            <div class="empty">Aucun mouvement. Le stock change quand une production, une vente, un stock initial ou un ajustement est confirmé.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Date</th><th>Produit</th><th>Type</th><th class="num">Quantité</th><th class="num">Après</th><th>Motif</th><th>Auteur</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($movements as $movement)
                        <tr>
                            <td>{{ $movement->occurred_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $movement->product->name }}</td>
                            <td>{{ $movement->typeLabel() }}</td>
                            <td class="num">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                            <td class="num">{{ $movement->quantity_after }}</td>
                            <td>{{ $movement->reason }}</td>
                            <td>{{ $movement->recorder->name }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pager', ['rows' => $movements])
        @endif
    </section>
@endsection
