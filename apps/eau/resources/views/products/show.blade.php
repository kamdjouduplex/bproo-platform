@extends('layouts.app')

@section('title', $product->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $product->name }}</h1>
            <p class="lede">{{ $product->sku }} · {{ $product->packaging_format }}@if ($product->volume) · {{ $product->volume }}@endif</p>
        </div>
        <div class="actions no-print">
            @if (auth()->user()->isAdmin())
                <a class="btn" href="{{ route('products.edit', $product) }}">Modifier</a>
            @endif
            @if ($product->is_active && auth()->user()->canAccess('sales'))
                <a class="btn secondary" href="{{ route('sales.create', ['produit' => $product->id]) }}">Vendre</a>
            @endif
            <a class="btn secondary" href="{{ route('products.index') }}">Retour à la liste</a>
        </div>
    </div>
    @include('partials.catalog-tabs')
    @if ($product->isLowStock())
        <div class="alert alert-warn">Stock au seuil ou en dessous : {{ $product->stock_quantity }} {{ $product->unit }} pour un seuil de {{ $product->min_stock }}.</div>
    @endif
    @unless ($product->is_active)
        <div class="alert alert-bad">Ce produit est inactif. Il ne peut plus être produit ni vendu. Les opérations déjà enregistrées restent visibles.</div>
    @endunless
    <div class="grid cards">
        <article class="card"><span>Stock</span><strong>{{ $product->stock_quantity }} {{ $product->unit }}</strong></article>
        <article class="card"><span>Prix de vente</span><strong>@money($product->selling_price)</strong></article>
        <article class="card"><span>Valeur du stock</span><strong>@money($product->stockValue())</strong></article>
        <article class="card">
            <span>Marge par unité</span>
            <strong>@if ($product->unitMargin() !== null)@money($product->unitMargin())@else — @endif</strong>
        </article>
    </div>
    <div class="two-col">
        <section class="panel stack">
            <h2>Conditionnements</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Unité</th><th class="num">Facteur</th><th class="num">Prix</th><th>Origine du prix</th></tr>
                    </thead>
                    <tbody>
                    @foreach ($product->units as $unit)
                        <tr>
                            <td>{{ $unit->name }}@if ($unit->is_base) <span class="muted">unité de stock</span>@endif</td>
                            <td class="num">{{ $unit->factor }}</td>
                            <td class="num">@money($unit->resolvedPrice())</td>
                            <td>{{ $unit->selling_price === null ? 'Calculé' : 'Saisi sur le produit' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <p class="muted">Vendre un conditionnement retire quantité × facteur du stock, en {{ $product->unit }}.</p>
        </section>
        <section class="panel stack">
            <h2>Prix de revient</h2>
            <p>Coût de production : @if ($product->production_cost !== null)@money($product->production_cost) par {{ $product->unit }}@else<span class="muted">non renseigné, la marge n'est pas calculée</span>@endif</p>
            <p>Seuil d'alerte : {{ $product->min_stock }} {{ $product->unit }}</p>
            <p class="muted">Le stock ne se modifie pas sur cette fiche. Il suit la production, les ventes et les ajustements.</p>
        </section>
    </div>
    <section class="panel stack">
        <h2>Derniers mouvements de stock</h2>
        @if ($movements->isEmpty())
            <p class="muted">Aucun mouvement pour le moment.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Type</th><th class="num">Quantité</th><th class="num">Stock après</th><th>Motif</th></tr></thead>
                    <tbody>
                    @foreach ($movements as $movement)
                        <tr>
                            <td>{{ $movement->occurred_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $movement->typeLabel() }}</td>
                            <td class="num">{{ $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity }}</td>
                            <td class="num">{{ $movement->quantity_after }}</td>
                            <td>{{ $movement->reason }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    @if (auth()->user()->canAccess('sales'))
        <section class="panel stack">
            <h2>Dernières ventes de ce produit</h2>
            @if ($saleItems->isEmpty())
                <p class="muted">Aucune vente enregistrée.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Vente</th><th>Client</th><th>Conditionnement</th><th class="num">Qté</th><th class="num">Total ligne</th><th>Statut</th></tr></thead>
                        <tbody>
                        @foreach ($saleItems as $item)
                            <tr>
                                <td>{{ $item->sale->sold_at->format('d/m/Y H:i') }}</td>
                                <td><a href="{{ route('sales.show', $item->sale) }}">{{ $item->sale->number }}</a></td>
                                <td>{{ $item->sale->customer->name }}</td>
                                <td>{{ $item->unit_name }} ×{{ $item->factor }}</td>
                                <td class="num">{{ $item->quantity }}</td>
                                <td class="num">@money($item->line_total)</td>
                                <td><span class="status {{ $item->sale->status === 'reversed' ? 'reversed' : $item->sale->payment_status }}">{{ $item->sale->paymentStatusLabel() }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
@endsection
