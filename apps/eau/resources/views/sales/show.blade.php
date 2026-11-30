@extends('layouts.app')

@section('title', $sale->number)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $sale->number }}</h1>
            <p class="lede">{{ $sale->sold_at->format('d/m/Y H:i') }} · {{ $sale->customer->name }} · {{ $sale->recorder->name }}</p>
        </div>
        <div class="actions no-print">
            <a class="btn" href="{{ route('sales.receipt', $sale) }}" target="_blank">Imprimer le reçu</a>
            <a class="btn secondary" href="{{ route('sales.create') }}">Nouvelle vente</a>
        </div>
    </div>
    @if ($sale->status === 'reversed')
        <div class="alert alert-bad">Vente annulée le {{ $sale->reversed_at?->format('d/m/Y H:i') }}. Motif : {{ $sale->reversal_reason }}. Le stock a été rétabli et les encaissements liés ont été annulés.</div>
    @endif
    <section class="panel stack">
        <div class="grid cards">
            <article class="card"><span>Total</span><strong>@money($sale->total)</strong></article>
            <article class="card"><span>Encaissé</span><strong>@money($sale->amount_paid)</strong></article>
            <article class="card"><span>Reste dû</span><strong>@money($sale->balance)</strong></article>
            <article class="card"><span>Statut</span><strong>{{ $sale->paymentStatusLabel() }}</strong></article>
        </div>
        @if ($sale->discount_amount > 0)
            <p>Remise : @money($sale->discount_amount)</p>
        @endif
        <div class="table-wrap">
            <table>
                <thead><tr><th>Produit</th><th>Unité</th><th class="num">Qté</th><th class="num">Prix</th><th class="num">Total</th><th class="num">Stock sorti</th></tr></thead>
                <tbody>
                @foreach ($sale->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->unit_name }} ×{{ $item->factor }}</td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">@money($item->unit_price)</td>
                        <td class="num">@money($item->line_total)</td>
                        <td class="num">{{ $item->stock_quantity }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <h2>Encaissements</h2>
        @if ($sale->payments->isEmpty())
            <p class="muted">Aucun encaissement sur cette vente.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Numéro</th><th>Mode</th><th>Référence</th><th class="num">Montant</th><th>Statut</th></tr></thead>
                    <tbody>
                    @foreach ($sale->payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $payment->reference }}</td>
                            <td>{{ $payment->methodLabel() }}</td>
                            <td>{{ $payment->transaction_reference ?: '—' }}</td>
                            <td class="num">@money($payment->amount)</td>
                            <td>{{ $payment->status === 'confirmed' ? 'Confirmé' : 'Annulé' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($sale->status === 'confirmed' && \App\Support\Money::gt($sale->balance, '0') && ! $sale->customer->is_walk_in)
            <a class="btn secondary" href="{{ route('payments.create', ['client' => $sale->customer_id, 'vente' => $sale->id]) }}">Encaisser le solde</a>
        @endif
        @if ($sale->notes)<p>{{ $sale->notes }}</p>@endif
        @if ($sale->status !== 'reversed')
            <form method="POST" action="{{ route('sales.reverse', $sale) }}" data-confirm="Annuler cette vente ? Le stock sera rétabli et les encaissements liés seront annulés.">
                @csrf
                <label>Motif d'annulation
                    <input name="reason" required>
                </label>
                <button class="danger" type="submit">Annuler la vente</button>
            </form>
        @endif
    </section>
@endsection
