@extends('layouts.app')

@section('title', 'Nouvelle dépense')

@section('content')
    <div class="page-head"><div><h1>Nouvelle dépense</h1></div></div>
    <form class="panel form-grid" method="POST" action="{{ route('expenses.store') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
        <label>Date
            <input type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" required>
        </label>
        <label>Catégorie
            <select name="category_id" required>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="span-2">Description
            <input name="description" value="{{ old('description') }}" required>
        </label>
        <label>Montant
            <input name="amount" value="{{ old('amount') }}" required inputmode="decimal">
        </label>
        <label>Mode de paiement
            <select name="payment_method">
                <option value="">Non précisé</option>
                @include('partials.payment-method-options', ['field' => 'payment_method'])
            </select>
        </label>
        <label>Fournisseur ou bénéficiaire
            <input name="payee" value="{{ old('payee') }}">
        </label>
        <label>Référence
            <input name="reference" value="{{ old('reference') }}" placeholder="N° de facture, reçu…">
        </label>
        <label class="check"><input type="checkbox" name="is_paid" value="1" @checked(old('is_paid', true))> Déjà payée</label>
        <label class="span-2">Notes
            <textarea name="notes">{{ old('notes') }}</textarea>
        </label>
        <div class="span-2 actions">
            <button type="submit">Enregistrer</button>
            <a class="btn secondary" href="{{ route('expenses.index') }}">Annuler</a>
        </div>
    </form>
@endsection
