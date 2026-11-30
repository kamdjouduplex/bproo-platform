@extends('layouts.app')

@section('title', 'Nouveau paiement')

@section('content')
    <div class="page-head">
        <div>
            <h1>Encaisser</h1>
            <p class="lede">Liez le paiement à une vente, ou laissez la vente vide pour régler d'abord les ventes les plus anciennes, puis le solde d'ouverture.</p>
        </div>
    </div>
    <form class="panel stack" method="GET">
        <label>Client pour voir ses ventes ouvertes
            <select name="client" onchange="this.form.submit()">
                <option value="">Choisir</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected($selectedCustomer == $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </label>
    </form>
    <form class="panel form-grid" method="POST" action="{{ route('payments.store') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <label>Date
            <input type="datetime-local" name="paid_at" value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" required>
        </label>
        <label>Client
            <select name="customer_id" required>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $selectedCustomer) == $customer->id)>{{ $customer->name }} — dû @money($customer->balance())</option>
                @endforeach
            </select>
        </label>
        <label>Vente (optionnel)
            <select name="sale_id">
                <option value="">Répartir sur le solde</option>
                @foreach ($sales as $sale)
                    @if ($sale->status === 'confirmed' && \App\Support\Money::gt($sale->remaining(), '0'))
                        <option value="{{ $sale->id }}" @selected(old('sale_id', $selectedSale) == $sale->id)>{{ $sale->number }} — reste @money($sale->remaining())</option>
                    @endif
                @endforeach
            </select>
        </label>
        <label>Montant
            <input name="amount" value="{{ old('amount') }}" required inputmode="decimal">
        </label>
        <label>Mode
            <select name="method" required>
                @include('partials.payment-method-options', ['field' => 'method'])
            </select>
        </label>
        <label>Référence externe
            <input name="transaction_reference" value="{{ old('transaction_reference') }}">
        </label>
        <label class="span-2">Notes
            <textarea name="notes">{{ old('notes') }}</textarea>
        </label>
        <div class="span-2"><button type="submit">Enregistrer le paiement</button></div>
    </form>
@endsection
