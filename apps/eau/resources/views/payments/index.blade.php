@extends('layouts.app')

@section('title', 'Paiements')

@section('content')
    <div class="page-head">
        <div>
            <h1>Paiements</h1>
            <p class="lede">L'encaissement est distinct du chiffre d'affaires. Un paiement partiel laisse le reste ouvert.</p>
        </div>
        <a class="btn" href="{{ route('payments.create') }}">Nouveau paiement</a>
    </div>
    <form class="filters" method="GET">
        <label>Du <input type="date" name="du" value="{{ request('du') }}"></label>
        <label>Au <input type="date" name="au" value="{{ request('au') }}"></label>
        <label>Client
            <select name="client">
                <option value="">Tous</option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(request('client') == $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Filtrer</button>
    </form>
    <section class="panel">
        @if ($payments->isEmpty())
            <div class="empty">Aucun paiement.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Référence</th><th>Client</th><th>Vente</th><th class="num">Montant</th><th>Mode</th><th>Statut</th></tr></thead>
                    <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $payment->reference }}</td>
                            <td>{{ $payment->customer->name }}</td>
                            <td>{{ $payment->sale?->number ?? 'Solde d\'ouverture' }}</td>
                            <td class="num">@money($payment->amount)</td>
                            <td>{{ $payment->methodLabel() }}</td>
                            <td>{{ $payment->status === 'confirmed' ? 'Confirmé' : 'Annulé' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pager', ['rows' => $payments])
        @endif
    </section>
@endsection
