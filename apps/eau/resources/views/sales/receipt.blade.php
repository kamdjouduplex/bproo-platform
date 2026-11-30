@extends('layouts.print')

@section('title', 'Reçu '.$sale->number)

@section('content')
    <article class="receipt">
        <div class="receipt-head">
            <div>
                <h1>{{ $company }}</h1>
                @if ($address)<div>{{ $address }}</div>@endif
                @if ($phone)<div>{{ $phone }}</div>@endif
            </div>
            <div>
                <strong>Reçu {{ $sale->number }}</strong>
                <div>{{ $sale->sold_at->format('d/m/Y H:i') }}</div>
                <div>{{ $sale->customer->name }}</div>
                @if ($sale->status === 'reversed')
                    <div><strong>Vente annulée — ce reçu n'est plus valable</strong></div>
                @endif
            </div>
        </div>
        <table>
            <thead><tr><th>Produit</th><th class="num">Qté</th><th class="num">Prix</th><th class="num">Total</th></tr></thead>
            <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product_name }} — {{ $item->unit_name }}@if ($item->factor > 1) (×{{ $item->factor }})@endif</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">@money($item->unit_price)</td>
                    <td class="num">@money($item->line_total)</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p>Sous-total : @money($sale->subtotal)</p>
        @if ($sale->discount_amount > 0)<p>Remise : @money($sale->discount_amount)</p>@endif
        <p><strong>Total : @money($sale->total)</strong></p>
        <p>Encaissé : @money($sale->amount_paid)</p>
        <p>Reste dû : @money($sale->balance)</p>
        @foreach ($sale->payments->where('status', 'confirmed') as $payment)
            <p>{{ $payment->methodLabel() }} @if($payment->transaction_reference) — {{ $payment->transaction_reference }} @endif : @money($payment->amount)</p>
        @endforeach
        @if ($sale->notes)<p>{{ $sale->notes }}</p>@endif
        <p>{{ $footer }}</p>
        <p class="muted">Servi par {{ $sale->recorder->name }}</p>
        <button class="no-print" type="button" onclick="window.print()">Imprimer</button>
    </article>
@endsection
