@extends('layouts.app')

@section('title', 'Ventes')

@section('content')
    <div class="page-head">
        <div>
            <h1>Ventes</h1>
            <p class="lede">Les ventes confirmées ne se suppriment pas : elles s'annulent, et le stock revient.</p>
        </div>
        <a class="btn" href="{{ route('sales.create') }}">Nouvelle vente</a>
    </div>
    <form class="filters" method="GET">
        <label>Du <input type="date" name="du" value="{{ request('du') }}"></label>
        <label>Au <input type="date" name="au" value="{{ request('au') }}"></label>
        <label>Numéro <input name="numero" value="{{ request('numero') }}"></label>
        <label>Client
            <select name="client">
                <option value="">Tous</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(request('client') == $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Produit
            <select name="produit">
                <option value="">Tous</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(request('produit') == $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Document
            <select name="etat">
                <option value="">Tous</option>
                <option value="confirmed" @selected(request('etat') === 'confirmed')>Confirmées</option>
                <option value="reversed" @selected(request('etat') === 'reversed')>Annulées</option>
            </select>
        </label>
        <label>Paiement
            <select name="statut">
                <option value="">Tous</option>
                @foreach (config('eau.payment_statuses') as $value => $label)
                    <option value="{{ $value }}" @selected(request('statut') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Filtrer</button>
    </form>
    <div class="grid cards">
        <article class="card"><span>Ventes confirmées</span><strong>{{ $summary['confirmed'] }}</strong></article>
        <article class="card"><span>Chiffre confirmé</span><strong data-summary="confirmed-total">@money($summary['total'])</strong></article>
        <article class="card"><span>Encaissé</span><strong>@money($summary['paid'])</strong></article>
        <article class="card"><span>Reste à encaisser</span><strong>@money($summary['balance'])</strong></article>
    </div>
    @if ($summary['reversed'] > 0)
        <p class="muted">{{ $summary['reversed'] }} vente{{ $summary['reversed'] > 1 ? 's' : '' }} annulée{{ $summary['reversed'] > 1 ? 's' : '' }} dans cette sélection. Elles ne sont pas dans le chiffre.</p>
    @endif
    <section class="panel">
        @if ($sales->isEmpty())
            <div class="empty">Aucune vente pour ces critères.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Numéro</th><th>Client</th><th class="num">Total</th><th class="num">Encaissé</th><th class="num">Reste</th><th>Statut</th></tr></thead>
                    <tbody>
                    @foreach ($sales as $sale)
                        <tr>
                            <td>{{ $sale->sold_at->format('d/m/Y H:i') }}</td>
                            <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->number }}</a></td>
                            <td>{{ $sale->customer->name }}</td>
                            <td class="num">@money($sale->total)</td>
                            <td class="num">@money($sale->amount_paid)</td>
                            <td class="num">@if ($sale->status === 'reversed')<span class="muted">—</span>@else @money($sale->balance) @endif</td>
                            <td><span class="status {{ $sale->status === 'reversed' ? 'reversed' : $sale->payment_status }}">{{ $sale->paymentStatusLabel() }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pager', ['rows' => $sales])
        @endif
    </section>
@endsection
