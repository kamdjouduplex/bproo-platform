@extends('layouts.app')

@section('title', 'Référentiels')

@section('content')
    <div class="page-head">
        <div>
            <h1>Référentiels</h1>
            <p class="lede">Listes utilisées par les produits, les clients, les paiements et les dépenses. On les ajoute et on les modifie ici.</p>
        </div>
    </div>

    <div class="tabs">
        @foreach ($groups as $key => $meta)
            <a class="{{ $group === $key ? 'is-active' : '' }}" href="{{ route('references.index', ['groupe' => $key]) }}">{{ $meta['label'] }}</a>
        @endforeach
        <a class="{{ $group === 'expense_category' ? 'is-active' : '' }}" href="{{ route('references.index', ['groupe' => 'expense_category']) }}">Catégories de dépenses</a>
    </div>

    @if ($group === 'expense_category')
        <p class="muted" style="margin-bottom: 12px;">Électricité, emballages, carburant, salaires. Une catégorie déjà utilisée dans une dépense se désactive, elle ne s'efface pas.</p>
        <form class="panel filters" method="POST" action="{{ route('references.expenses.store') }}">
            @csrf
            <label>Nouvelle catégorie
                <input name="name" value="{{ old('name') }}" required>
            </label>
            <button type="submit">Ajouter</button>
        </form>
        <section class="panel">
            @if ($categories->isEmpty())
                <div class="empty">Aucune catégorie.</div>
            @else
                @include('references.rows', ['rows' => $categories, 'kind' => 'expense'])
            @endif
        </section>
    @else
        <p class="muted" style="margin-bottom: 12px;">{{ $groups[$group]['help'] }} Un élément déjà utilisé se désactive : les fiches et les ventes déjà enregistrées gardent leur valeur.</p>
        <form class="panel filters" method="POST" action="{{ route('references.store') }}">
            @csrf
            <input type="hidden" name="groupe" value="{{ $group }}">
            <label>Nom
                <input name="name" value="{{ old('name') }}" required>
            </label>
            @if ($group === 'sale_packaging')
                <label>Facteur
                    <input type="number" min="2" max="10000" name="factor" value="{{ old('factor') }}" required>
                </label>
            @endif
            <button type="submit">Ajouter</button>
        </form>
        <section class="panel">
            @if ($items->isEmpty())
                <div class="empty">Cette liste est vide. Ajoutez une première valeur ci-dessus.</div>
            @else
                @include('references.rows', ['rows' => $items, 'kind' => $group])
            @endif
        </section>
    @endif
@endsection
