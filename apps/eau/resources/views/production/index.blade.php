@extends('layouts.app')

@section('title', 'Production')

@section('content')
    <div class="page-head">
        <div>
            <h1>Production</h1>
            <p class="lede">La quantité nette (produite − rejetée) entre en stock une seule fois, à la confirmation.</p>
        </div>
        <a class="btn" href="{{ route('production.create') }}">Nouvelle production</a>
    </div>
    <form class="filters" method="GET">
        <label>Du <input type="date" name="du" value="{{ request('du') }}"></label>
        <label>Au <input type="date" name="au" value="{{ request('au') }}"></label>
        <label>Produit
            <select name="produit">
                <option value="">Tous</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" @selected(request('produit') == $product->id)>{{ $product->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Filtrer</button>
    </form>
    <section class="panel">
        @if ($batches->isEmpty())
            <div class="empty">Aucune production enregistrée.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Référence</th><th>Produit</th><th class="num">Brut</th><th class="num">Rejeté</th><th class="num">Net</th><th>Statut</th></tr></thead>
                    <tbody>
                    @foreach ($batches as $batch)
                        <tr>
                            <td>{{ $batch->production_date->format('d/m/Y') }}</td>
                            <td><a href="{{ route('production.show', $batch) }}">{{ $batch->reference }}</a></td>
                            <td>{{ $batch->product->name }}</td>
                            <td class="num">{{ $batch->gross_quantity }}</td>
                            <td class="num">{{ $batch->rejected_quantity }}</td>
                            <td class="num">{{ $batch->net_quantity }}</td>
                            <td>{{ $batch->status === 'confirmed' ? 'Confirmée' : 'Annulée' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pager', ['rows' => $batches])
        @endif
    </section>
@endsection
