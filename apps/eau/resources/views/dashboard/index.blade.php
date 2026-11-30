@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
    @php $user = auth()->user(); @endphp
    <div class="page-head">
        <div>
            <h1>Tableau de bord</h1>
            <p class="lede">{{ $period->label }} du {{ $period->start->translatedFormat('d M Y') }} au {{ $period->end->translatedFormat('d M Y') }}. Les créances et le stock sont la situation actuelle.</p>
        </div>
    </div>
    <form class="filters" method="GET">
        <label>Période
            <select name="periode">
                @foreach (['jour' => 'Jour', 'semaine' => 'Semaine', 'mois' => 'Mois'] as $value => $label)
                    <option value="{{ $value }}" @selected($period->key === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Date
            <input type="date" name="date" value="{{ $period->anchor }}">
        </label>
        <button type="submit">Afficher</button>
        <a class="btn secondary" href="{{ route('dashboard', ['periode' => $period->key, 'date' => $period->previousAnchor()]) }}">Précédent</a>
        <a class="btn secondary" href="{{ route('dashboard', ['periode' => $period->key, 'date' => $period->nextAnchor()]) }}">Suivant</a>
    </form>

    <div class="grid cards">
        @if ($user->canAccess('production') || $user->isAdmin())
            <article class="card"><span>Production nette</span><strong>{{ $summary['production_net'] }}</strong></article>
            <article class="card"><span>Unités produites (brut)</span><strong>{{ $summary['production_gross'] }}</strong></article>
            <article class="card"><span>Unités rejetées</span><strong>{{ $summary['production_rejected'] }}</strong></article>
        @endif
        @if ($user->canAccess('sales') || $user->isAdmin())
            <article class="card"><span>Chiffre d'affaires</span><strong>@money($summary['sales_amount'])</strong></article>
            <article class="card"><span>Unités de stock vendues</span><strong>{{ $summary['units_sold'] }}</strong></article>
            <article class="card"><span>Encaissements</span><strong>@money($summary['payments_amount'])</strong></article>
            <article class="card"><span>Créances clients</span><strong>@money($summary['outstanding'])</strong></article>
        @endif
        @if ($user->canAccess('expenses'))
            <article class="card"><span>Dépenses enregistrées</span><strong>@money($summary['expenses_amount'])</strong></article>
            <article class="card"><span>Dont déjà payées</span><strong>@money($summary['expenses_paid'])</strong></article>
        @endif
    </div>

    <div class="two-col">
        @if ($user->canAccess('sales'))
        <section class="panel">
            <h2 class="section-title">Ventes et encaissements</h2>
            @if (collect($summary['series'])->sum(fn ($point) => (float) $point['sales'] + (float) $point['payments']) > 0)
                <div class="chart">
                    @foreach ($summary['series'] as $point)
                        <div class="bar-col">
                            <div class="bars">
                                <div class="bar" style="height: {{ max($point['sales_height'], 2) }}%"></div>
                                <div class="bar alt" style="height: {{ max($point['payments_height'], 2) }}%"></div>
                            </div>
                            {{ $point['label'] }}
                        </div>
                    @endforeach
                </div>
                <p class="muted">Barre foncée : chiffre d'affaires. Barre claire : encaissements. Ce ne sont pas les mêmes montants.</p>
            @else
                <div class="empty">Aucune vente ni encaissement sur cette période.</div>
            @endif
        </section>
        @endif
        <section class="panel">
            <h2 class="section-title">Alertes de stock</h2>
            @if ($summary['low_stock']->isEmpty())
                <div class="empty">Aucun produit sous le seuil.</div>
            @else
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Produit</th><th class="num">Stock</th><th class="num">Seuil</th></tr></thead>
                        <tbody>
                        @foreach ($summary['low_stock'] as $product)
                            <tr class="low">
                                <td>{{ $product->name }}</td>
                                <td class="num">{{ $product->stock_quantity }} {{ $product->unit }}</td>
                                <td class="num">{{ $product->min_stock }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <section class="panel">
        <h2 class="section-title">Stock actuel</h2>
        @if ($summary['stock']->isEmpty())
            <div class="empty">Aucun produit configuré. @if ($user->isAdmin())<a href="{{ route('products.create') }}">Créer le premier produit</a>@endif</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Produit</th><th>Format</th><th class="num">Stock</th><th class="num">Seuil</th>@if ($user->canAccess('sales'))<th class="num">Prix</th>@endif</tr></thead>
                    <tbody>
                    @foreach ($summary['stock'] as $product)
                        <tr class="{{ $product->isLowStock() ? 'low' : '' }}">
                            <td>{{ $product->name }} @unless($product->is_active)<span class="muted">(inactif)</span>@endunless</td>
                            <td>{{ $product->packaging_format }} {{ $product->volume }}</td>
                            <td class="num">{{ $product->stock_quantity }} {{ $product->unit }}</td>
                            <td class="num">{{ $product->min_stock }}</td>
                            @if ($user->canAccess('sales'))<td class="num">@money($product->selling_price)</td>@endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
