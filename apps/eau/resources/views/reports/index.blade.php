@extends('layouts.app')

@section('title', 'Rapports')

@section('content')
    @php $user = auth()->user(); @endphp
    <div class="page-head">
        <div>
            <h1>Rapports</h1>
            <p class="lede">Le chiffre d'affaires n'est pas la trésorerie. La marge brute n'est pas un bénéfice net.</p>
        </div>
        <a class="btn secondary" href="{{ route('reports.export', ['type' => $type, 'du' => $from->toDateString(), 'au' => $to->toDateString()]) }}">Exporter CSV</a>
    </div>
    <div class="tabs">
        @if ($user->canAccess('reports.sales'))<a class="{{ $type === 'ventes' ? 'is-active' : '' }}" href="{{ route('reports.index', ['type' => 'ventes']) }}">Ventes</a>@endif
        @if ($user->canAccess('reports.production'))<a class="{{ $type === 'production' ? 'is-active' : '' }}" href="{{ route('reports.index', ['type' => 'production']) }}">Production</a>@endif
        <a class="{{ $type === 'stock' ? 'is-active' : '' }}" href="{{ route('reports.index', ['type' => 'stock']) }}">Stock</a>
        @if ($user->canAccess('reports.finance'))<a class="{{ $type === 'finances' ? 'is-active' : '' }}" href="{{ route('reports.index', ['type' => 'finances']) }}">Synthèse</a>@endif
    </div>
    <form class="filters" method="GET">
        <input type="hidden" name="type" value="{{ $type }}">
        <label>Du <input type="date" name="du" value="{{ $from->toDateString() }}"></label>
        <label>Au <input type="date" name="au" value="{{ $to->toDateString() }}"></label>
        <button type="submit">Filtrer</button>
    </form>

    @if ($type === 'ventes')
        <div class="grid cards">
            <article class="card"><span>Chiffre d'affaires</span><strong>@money($data['total'])</strong></article>
            <article class="card"><span>Nombre de ventes</span><strong>{{ $data['count'] }}</strong></article>
        </div>
        <section class="panel">
            <h2 class="section-title">Par statut de paiement</h2>
            @forelse ($data['by_status'] as $row)
                <p>{{ $row['status'] }} — {{ $row['count'] }} — @money($row['total'])</p>
            @empty
                <div class="empty">Aucune vente sur la période.</div>
            @endforelse
        </section>
        <section class="panel">
            <h2 class="section-title">Par produit</h2>
            @foreach ($data['by_product'] as $row)
                <p>{{ $row['product'] }} — {{ $row['units'] }} unités de stock — @money($row['total'])</p>
            @endforeach
        </section>
        <section class="panel">
            <h2 class="section-title">Par client</h2>
            @foreach ($data['by_customer'] as $row)
                <p>{{ $row['customer'] }} — {{ $row['count'] }} ventes — @money($row['total'])</p>
            @endforeach
        </section>
    @elseif ($type === 'production')
        <div class="grid cards">
            <article class="card"><span>Brut</span><strong>{{ $data['gross'] }}</strong></article>
            <article class="card"><span>Rejeté</span><strong>{{ $data['rejected'] }}</strong></article>
            <article class="card"><span>Net</span><strong>{{ $data['net'] }}</strong></article>
        </div>
        <section class="panel">
            @forelse ($data['by_product'] as $row)
                <p>{{ $row->name }} — brut {{ $row->gross }}, rejeté {{ $row->rejected }}, net {{ $row->net }}</p>
            @empty
                <div class="empty">Aucune production sur la période.</div>
            @endforelse
        </section>
    @elseif ($type === 'stock')
        <section class="panel">
            <h2 class="section-title">Stock actuel</h2>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Produit</th><th class="num">Stock</th><th class="num">Seuil</th></tr></thead>
                    <tbody>
                    @foreach ($data['products'] as $product)
                        <tr class="{{ $product->isLowStock() ? 'low' : '' }}">
                            <td>{{ $product->name }}</td>
                            <td class="num">{{ $product->stock_quantity }} {{ $product->unit }}</td>
                            <td class="num">{{ $product->min_stock }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel">
            <h2 class="section-title">Ajustements de la période</h2>
            @forelse ($data['adjustments'] as $movement)
                <p>{{ $movement->occurred_at->format('d/m/Y') }} — {{ $movement->product->name }} — {{ $movement->quantity }} — {{ $movement->reason }}</p>
            @empty
                <div class="empty">Aucun ajustement.</div>
            @endforelse
        </section>
    @else
        <div class="grid cards">
            <article class="card"><span>Chiffre d'affaires</span><strong>@money($data['sales'])</strong></article>
            <article class="card"><span>Encaissements</span><strong>@money($data['payments'])</strong></article>
            <article class="card"><span>Créances actuelles</span><strong>@money($data['outstanding'])</strong></article>
            <article class="card"><span>Dépenses enregistrées</span><strong>@money($data['expenses'])</strong></article>
            <article class="card"><span>Dépenses payées</span><strong>@money($data['expenses_paid'])</strong></article>
            <article class="card"><span>Marge brute estimée</span><strong>{{ $data['margin'] === null ? 'Coût incomplet' : '' }}@if($data['margin'] !== null)@money($data['margin'])@endif</strong></article>
        </div>
        <section class="panel">
            <p>La marge brute estimée vaut le chiffre d'affaires après remise moins le coût de production des unités vendues. Elle n'apparaît que si chaque ligne vendue a un coût. Elle ne déduit pas les dépenses et ce n'est pas un bénéfice net.</p>
        </section>
    @endif
@endsection
