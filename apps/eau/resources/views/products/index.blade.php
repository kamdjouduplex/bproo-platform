@extends('layouts.app')

@section('title', 'Produits')

@section('content')
    <div class="page-head">
        <div>
            <h1>Produits et stock</h1>
            <p class="lede">Le stock affiché vient des mouvements. Le prix et les conditionnements se règlent sur la fiche.</p>
        </div>
        @if (auth()->user()->isAdmin())
            <a class="btn" href="{{ route('products.create') }}">Nouveau produit</a>
        @endif
    </div>
    @include('partials.catalog-tabs')
    <form class="filters" method="GET">
        @if ($showAll)
            <input type="hidden" name="tous" value="1">
        @endif
        <label>Recherche
            <input name="q" value="{{ $search }}" placeholder="Nom, SKU, format, volume">
        </label>
        <label>Stock
            <select name="stock">
                <option value="">Tous</option>
                <option value="alerte" @selected(request('stock') === 'alerte')>En alerte</option>
            </select>
        </label>
        <button type="submit">Filtrer</button>
        @if ($showAll)
            <a class="btn secondary" href="{{ route('products.index', request()->except('tous', 'page')) }}">Masquer les inactifs</a>
        @else
            <a class="btn secondary" href="{{ route('products.index', array_merge(request()->except('page'), ['tous' => 1])) }}">Afficher aussi les inactifs</a>
        @endif
    </form>
    <div class="grid cards">
        <article class="card"><span>Produits affichés</span><strong>{{ $products->count() }}</strong></article>
        <article class="card"><span>Alertes de stock</span><strong>{{ $alertCount }}</strong></article>
        <article class="card"><span>Valeur au prix de vente</span><strong>@money($stockValue)</strong></article>
    </div>
    <section class="panel">
        @if ($products->isEmpty())
            <div class="empty">Aucun produit pour ces critères. Les formats se créent dans Référentiels, puis le produit ici.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th>SKU</th>
                            <th>Format</th>
                            <th class="num">Stock</th>
                            <th class="num">Prix</th>
                            <th class="num">Marge</th>
                            <th>Conditionnements</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach ($products as $product)
                        <tr class="{{ $product->isLowStock() ? 'low' : '' }}">
                            <td>
                                <a href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                                @if ($product->isLowStock())<span class="status partial">Alerte</span>@endif
                                @unless ($product->is_active)<span class="status reversed">Inactif</span>@endunless
                            </td>
                            <td>{{ $product->sku }}</td>
                            <td>{{ $product->packaging_format }}@if ($product->volume) · {{ $product->volume }}@endif</td>
                            <td class="num">{{ $product->stock_quantity }} {{ $product->unit }}</td>
                            <td class="num">@money($product->selling_price)</td>
                            <td class="num">@if ($product->unitMargin() !== null)@money($product->unitMargin())@else<span class="muted">—</span>@endif</td>
                            <td>
                                @foreach ($product->units as $unit)
                                    <div>{{ $unit->name }} ×{{ $unit->factor }} — @money($unit->resolvedPrice())</div>
                                @endforeach
                            </td>
                            <td class="actions">
                                <a href="{{ route('products.show', $product) }}">Fiche</a>
                                @if (auth()->user()->isAdmin())
                                    <a href="{{ route('products.edit', $product) }}">Modifier</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
