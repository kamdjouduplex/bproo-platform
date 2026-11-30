@extends('layouts.app')

@section('title', $batch->reference)

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $batch->reference }}</h1>
            <p class="lede">{{ $batch->product->name }} · {{ $batch->production_date->format('d/m/Y') }} · {{ $batch->recorder->name }}</p>
        </div>
        <a class="btn secondary" href="{{ route('production.index') }}">Retour</a>
    </div>
    <section class="panel">
        <div class="grid cards">
            <article class="card"><span>Brut</span><strong>{{ $batch->gross_quantity }}</strong></article>
            <article class="card"><span>Rejeté</span><strong>{{ $batch->rejected_quantity }}</strong></article>
            <article class="card"><span>Net entré en stock</span><strong>{{ $batch->net_quantity }}</strong></article>
            <article class="card"><span>Statut</span><strong>{{ $batch->status === 'confirmed' ? 'Confirmée' : 'Annulée' }}</strong></article>
        </div>
        @if ($batch->material_cost)
            <p>Coût des intrants enregistré : @money($batch->material_cost). Ce montant n'est pas une dépense de trésorerie : saisissez la facture dans Dépenses si elle a été payée.</p>
        @endif
        @if ($batch->notes)<p>{{ $batch->notes }}</p>@endif
        @if ($batch->status === 'reversed')
            <p>Annulée le {{ $batch->reversed_at?->format('d/m/Y H:i') }} — {{ $batch->reversal_reason }}</p>
        @elseif (auth()->user()->isAdmin())
            <form method="POST" action="{{ route('production.reverse', $batch) }}" data-confirm="Annuler cette production et retirer la quantité nette du stock ?">
                @csrf
                <label>Motif d'annulation
                    <input name="reason" required>
                </label>
                <button class="danger" type="submit">Annuler la production</button>
            </form>
        @endif
    </section>
@endsection
