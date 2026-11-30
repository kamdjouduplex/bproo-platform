@extends('layouts.app')

@section('title', $product->exists ? 'Modifier le produit' : 'Nouveau produit')

@section('content')
    <div class="page-head">
        <div>
            <h1>{{ $product->exists ? 'Modifier le produit' : 'Nouveau produit' }}</h1>
            <p class="lede">Le format, l'unité et les packs se choisissent dans les listes de <a href="{{ route('references.index') }}">Référentiels</a>. Le volume et le prix restent propres à ce produit.</p>
        </div>
    </div>
    <form class="panel stack" method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" id="product-form" data-decimals="{{ \App\Models\Setting::get('currency_decimals', '0') }}">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $product->idempotency_key ?: (string) \Illuminate\Support\Str::uuid()) }}">
        <h2>Identité</h2>
        <div class="form-grid">
            <label>Nom
                <input name="name" value="{{ old('name', $product->name) }}" required maxlength="150">
            </label>
            <label>SKU
                <input name="sku" value="{{ old('sku', $product->sku) }}" required maxlength="50">
            </label>
            <label>Format d'emballage
                <select name="packaging_format" required>
                    <option value="">Choisir</option>
                    @foreach ($formats as $format)
                        <option value="{{ $format->name }}" @selected(old('packaging_format', $product->packaging_format) === $format->name)>{{ $format->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Volume
                <input name="volume" value="{{ old('volume', $product->volume) }}" placeholder="50 cl, 1,5 L…" maxlength="40">
            </label>
            <label>Unité de stock
                <select name="unit" required>
                    <option value="">Choisir</option>
                    @foreach ($stockUnits as $stockUnit)
                        <option value="{{ $stockUnit->name }}" @selected(old('unit', $product->unit) === $stockUnit->name)>{{ $stockUnit->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="check">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $product->is_active ? '1' : '0') === '1')>
                Produit actif, disponible à la production et à la vente
            </label>
        </div>
        <h2>Prix et seuil</h2>
        <div class="form-grid">
            <label>Prix de vente de l'unité de stock
                <input name="selling_price" value="{{ old('selling_price', $product->selling_price) }}" required inputmode="decimal" data-base-price>
            </label>
            <label>Coût de production (optionnel, par unité de stock)
                <input name="production_cost" value="{{ old('production_cost', $product->production_cost) }}" inputmode="decimal">
            </label>
            <label>Seuil d'alerte
                <input type="number" min="0" name="min_stock" value="{{ old('min_stock', $product->min_stock ?? 0) }}" required>
            </label>
            @if ($product->exists)
                <p class="muted">Stock actuel : {{ $product->stock_quantity }} {{ $product->unit }}. Il n'est pas modifié par cet enregistrement.</p>
            @else
                <label>Stock initial (optionnel, une seule fois)
                    <input type="number" min="0" name="opening_stock" value="{{ old('opening_stock') }}">
                </label>
            @endif
        </div>
        <h2>Conditionnements de vente</h2>
        <p class="muted">Cochez les packs, sacs ou caisses déjà définis dans Référentiels. Le facteur vient de cette liste. Laissez le prix vide pour le calculer (prix de l'unité × facteur).</p>
        @php
            $attached = $product->relationLoaded('units') ? $product->units->keyBy('reference_item_id') : collect();
        @endphp
        @forelse ($salePackagings as $packaging)
            @php
                $current = $attached->get($packaging->id);
                $posted = old('packagings');
                $checked = $posted === null
                    ? $current !== null
                    : filter_var(data_get($posted, $packaging->id.'.selected'), FILTER_VALIDATE_BOOLEAN);
                $price = data_get($posted, $packaging->id.'.price', $current->selling_price ?? '');
            @endphp
            <div class="form-grid pack-row" data-pack data-factor="{{ $packaging->factor }}">
                <label class="check">
                    <input type="hidden" name="packagings[{{ $packaging->id }}][selected]" value="0">
                    <input type="checkbox" name="packagings[{{ $packaging->id }}][selected]" value="1" @checked($checked)>
                    {{ $packaging->name }} · facteur {{ $packaging->factor }}
                </label>
                <label>Prix de ce conditionnement
                    <input name="packagings[{{ $packaging->id }}][price]" value="{{ $price }}" inputmode="decimal" data-pack-price>
                    <span class="muted" data-pack-hint></span>
                </label>
            </div>
        @empty
            <p class="muted">Aucun conditionnement de vente. <a href="{{ route('references.index', ['groupe' => 'sale_packaging']) }}">Ajoutez-en dans Référentiels</a>.</p>
        @endforelse
        <div class="actions">
            <button type="submit">Enregistrer</button>
            <a class="btn secondary" href="{{ $product->exists ? route('products.show', $product) : route('products.index') }}">Annuler</a>
        </div>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/produit.js') }}"></script>
@endpush
