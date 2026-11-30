@extends('layouts.app')

@section('title', 'Paramètres')

@section('content')
    <div class="page-head">
        <div>
            <h1>Paramètres</h1>
            <p class="lede">Devise, fuseau et règles de remise. Aucun taux de taxe n'est appliqué tant qu'il n'est pas configuré ici — il n'y en a pas dans cette version.</p>
        </div>
        <a class="btn secondary" href="{{ route('references.index') }}">Référentiels</a>
        <a class="btn secondary" href="{{ route('users.index') }}">Utilisateurs</a>
    </div>
    <form class="panel form-grid" method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')
        <label>Nom de l'entreprise
            <input name="company_name" value="{{ old('company_name', $settings['company_name']) }}" required>
        </label>
        <label>Téléphone
            <input name="phone" value="{{ old('phone', $settings['phone']) }}">
        </label>
        <label class="span-2">Adresse
            <input name="address" value="{{ old('address', $settings['address']) }}">
        </label>
        <label>Devise (code à 3 lettres)
            <input name="currency" value="{{ old('currency', $settings['currency']) }}" maxlength="3" required>
        </label>
        <label>Décimales monétaires
            <input type="number" min="0" max="2" name="currency_decimals" value="{{ old('currency_decimals', $settings['currency_decimals']) }}" required>
        </label>
        <label>Fuseau horaire
            <select name="timezone" required>
                @foreach (config('eau.timezones') as $value => $label)
                    <option value="{{ $value }}" @selected(old('timezone', $settings['timezone']) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="check"><input type="checkbox" name="sales_can_discount" value="1" @checked(old('sales_can_discount', $settings['sales_can_discount']))> Les opérateurs de vente peuvent accorder une remise</label>
        <label class="span-2">Pied de reçu
            <input name="receipt_footer" value="{{ old('receipt_footer', $settings['receipt_footer']) }}">
        </label>
        <div class="span-2"><button type="submit">Enregistrer</button></div>
    </form>
@endsection
