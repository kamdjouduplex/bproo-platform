@extends('layouts.app')

@section('title', 'Dépenses')

@section('content')
    <div class="page-head">
        <div>
            <h1>Dépenses</h1>
            <p class="lede">Charges d'exploitation. Une dépense enregistrée n'est pas forcément déjà payée.</p>
        </div>
        <a class="btn" href="{{ route('expenses.create') }}">Nouvelle dépense</a>
    </div>
    <form class="filters" method="GET">
        <label>Du <input type="date" name="du" value="{{ request('du') }}"></label>
        <label>Au <input type="date" name="au" value="{{ request('au') }}"></label>
        <label>Catégorie
            <select name="categorie">
                <option value="">Toutes</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('categorie') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit">Filtrer</button>
    </form>
    <section class="panel">
        @if ($expenses->isEmpty())
            <div class="empty">Aucune dépense.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Date</th><th>Catégorie</th><th>Description</th><th class="num">Montant</th><th>Payée</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($expenses as $expense)
                        <tr>
                            <td>{{ $expense->expense_date->format('d/m/Y') }}</td>
                            <td>{{ $expense->category->name }}</td>
                            <td>{{ $expense->description }} @if($expense->payee)<span class="muted">· {{ $expense->payee }}</span>@endif</td>
                            <td class="num">@money($expense->amount)</td>
                            <td>{{ $expense->is_paid ? 'Oui' : 'Non' }}</td>
                            <td>{{ $expense->status === 'confirmed' ? 'Enregistrée' : 'Annulée' }}</td>
                            <td>
                                @if ($expense->status === 'confirmed')
                                    <form method="POST" action="{{ route('expenses.reverse', $expense) }}" data-confirm="Annuler cette dépense ? Elle restera dans l'historique.">
                                        @csrf
                                        <input name="reason" placeholder="Motif" required>
                                        <button class="danger" type="submit">Annuler</button>
                                    </form>
                                @else
                                    {{ $expense->reversal_reason }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pager', ['rows' => $expenses])
        @endif
    </section>
    <p class="muted"><a href="{{ route('references.index', ['groupe' => 'expense_category']) }}">Gérer les catégories de dépenses</a></p>
@endsection
