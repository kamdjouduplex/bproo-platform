@extends('layouts.app')

@section('title', $customer->name)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $customer->name }}</h1>
            <p class="lede">{{ $customer->phone }} {{ $customer->category }} {{ $customer->address }}</p>
        </div>
        <div class="actions">
            <a class="btn secondary" href="{{ route('customers.edit', $customer) }}">Modifier</a>
            @unless ($customer->is_walk_in)
                <a class="btn" href="{{ route('payments.create', ['client' => $customer->id]) }}">Encaisser</a>
            @endunless
        </div>
    </div>
    <div class="grid cards">
        <article class="card"><span>Solde dû</span><strong>@money($balance)</strong></article>
        <article class="card"><span>Solde d'ouverture</span><strong>@money($customer->opening_balance)</strong></article>
    </div>
    <section class="panel">
        <h2 class="section-title">Relevé</h2>
        <p class="muted">Le débit augmente la dette. Le crédit est un encaissement. Le solde de clôture doit être égal au solde du compte.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Libellé</th><th class="num">Débit</th><th class="num">Crédit</th><th class="num">Solde</th></tr></thead>
                <tbody>
                @foreach ($statement['lines'] as $line)
                    <tr>
                        <td>{{ $line['date'] }}</td>
                        <td>{{ $line['label'] }}</td>
                        <td class="num">@money($line['debit'])</td>
                        <td class="num">@money($line['credit'])</td>
                        <td class="num">@money($line['balance'])</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @unless ($customer->is_walk_in)
        <section class="panel">
            <h2 class="section-title">Ajuster le solde</h2>
            <p class="muted">Montant positif : le client doit davantage. Montant négatif : remise de dette. Un motif est obligatoire. Le solde ne peut pas devenir un avoir.</p>
            <form class="form-grid" method="POST" action="{{ route('customers.adjust', $customer) }}">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
                <label>Date <input type="date" name="occurred_on" value="{{ now()->toDateString() }}" required></label>
                <label>Montant <input name="amount" inputmode="decimal" required placeholder="-500 ou 500"></label>
                <label class="span-2">Motif <input name="reason" required></label>
                <div class="span-2"><button type="submit">Enregistrer l'ajustement</button></div>
            </form>
        </section>
    @endunless
    @if ($customer->notes)<section class="panel"><h2>Notes</h2><p>{{ $customer->notes }}</p></section>@endif
@endsection
