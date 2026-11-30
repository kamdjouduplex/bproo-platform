<div class="tabs">
    <a class="{{ request()->routeIs('products.*') ? 'is-active' : '' }}" href="{{ route('products.index') }}">Produits</a>
    <a class="{{ request()->routeIs('stock.index') ? 'is-active' : '' }}" href="{{ route('stock.index') }}">Mouvements</a>
    @if (auth()->user()->canAccess('stock.adjust'))
        <a class="{{ request()->routeIs('stock.opening*') ? 'is-active' : '' }}" href="{{ route('stock.opening') }}">Stock initial</a>
        <a class="{{ request()->routeIs('stock.adjust*') ? 'is-active' : '' }}" href="{{ route('stock.adjust') }}">Ajustement</a>
    @endif
</div>
