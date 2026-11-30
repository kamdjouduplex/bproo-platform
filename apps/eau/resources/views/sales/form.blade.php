@extends('layouts.app')

@section('title', 'Nouvelle vente')

@section('content')
    <div class="page-head sale-page-head">
        <div>
            <h1>Nouvelle vente</h1>
            <p class="lede">Ajoutez les articles, vérifiez le total et encaissez. Le stock est contrôlé automatiquement.</p>
        </div>
        <a class="btn secondary sale-history-link" href="{{ route('sales.index') }}">Historique des ventes</a>
    </div>
    @if ($catalog->isEmpty())
        <div class="panel empty">Ajoutez d'abord un produit et du stock avant de vendre.</div>
    @else
        @php
            $postedLines = old('lines');
            $defaultProduct = $selectedProduct ?: ($catalog[0]['id'] ?? '');
            $walkInCustomer = $customers->firstWhere('is_walk_in', true);
            $selectedCustomerId = old('customer_id', $walkInCustomer?->id);
            $isWalkInSelected = $walkInCustomer !== null && (string) $selectedCustomerId === (string) $walkInCustomer->id;
            $saleLines = is_array($postedLines) && $postedLines !== []
                ? array_values($postedLines)
                : [[
                    'product_id' => $defaultProduct,
                    'product_unit_id' => '',
                    'quantity' => 1,
                    'unit_price' => '',
                ]];
        @endphp
        <form id="sale-app" class="sale-form" method="POST" action="{{ route('sales.store') }}" data-decimals="{{ \App\Models\Setting::get('currency_decimals', '0') }}">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="sale-layout">
                <div class="sale-main">
                    <section class="sale-card" aria-labelledby="sale-customer-heading">
                        <div class="sale-section-head">
                            <div>
                                <h2 id="sale-customer-heading">Acheteur et date</h2>
                                <p>Un passant n'a pas besoin d'une fiche client.</p>
                            </div>
                        </div>
                        <div class="form-grid sale-meta">
                            <label>Date et heure
                                <input type="datetime-local" name="sold_at" value="{{ old('sold_at', now()->format('Y-m-d\TH:i')) }}" required>
                            </label>
                            <label>Client ou passant
                                <select name="customer_id" id="customer_id" data-walkin="{{ $walkInCustomer?->id }}" required>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected($selectedCustomerId == $customer->id)>{{ $customer->is_walk_in ? 'Passant — vente au comptant' : $customer->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <div id="walkin-note" class="sale-context-note" role="status" hidden>
                            <span>Vente à un passant : paiement intégral obligatoire. Aucun compte nominatif ne sera créé.</span>
                            <button class="sale-note-close" type="button" aria-label="Fermer le message">×</button>
                        </div>
                    </section>

                    <section class="sale-card sale-items-card" aria-labelledby="sale-items-heading">
                        <div class="sale-section-head">
                            <div>
                                <h2 id="sale-items-heading">Articles (<span id="sale-line-count">{{ count($saleLines) }}</span>)</h2>
                                <p>Sélectionnez le produit, la quantité et le conditionnement.</p>
                            </div>
                            <button class="secondary sale-add-button" type="button" id="focus-sale-composer">Ajouter un article</button>
                        </div>
                        <div class="sale-composer" id="sale-composer">
                            <label>Produit
                                <select id="sale-product" data-compose-product>
                                    @foreach ($catalog as $product)
                                        <option value="{{ $product['id'] }}" @selected((string) $defaultProduct === (string) $product['id'])>{{ $product['name'] }} — {{ $product['stock'] }} {{ $product['unit'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Conditionnement
                                <select id="sale-unit" data-compose-unit></select>
                            </label>
                            <label>Qté
                                <span class="sale-quantity-control">
                                    <button class="secondary" type="button" data-qty-step="-1" aria-label="Diminuer la quantité">-</button>
                                    <input id="sale-quantity" data-compose-qty type="number" min="1" max="100000" value="1">
                                    <button class="secondary" type="button" data-qty-step="1" aria-label="Augmenter la quantité">+</button>
                                </span>
                            </label>
                            <label>Prix unitaire
                                <input id="sale-price" data-compose-price value="" inputmode="decimal">
                            </label>
                            <div class="sale-composer-actions">
                                <button class="sale-commit-button" id="add-line" type="button">Ajouter</button>
                                <button class="secondary" id="cancel-sale-edit" type="button" hidden>Annuler</button>
                            </div>
                        </div>
                        <div id="sale-composer-error" class="alert alert-bad sale-composer-error" role="alert" hidden></div>
                        <div id="sale-lines" class="sale-lines">
                            @foreach ($saleLines as $index => $line)
                                <div class="sale-line" data-sale-item>
                                    <input type="hidden" name="lines[{{ $index }}][product_id]" data-product value="{{ $line['product_id'] ?? '' }}">
                                    <input type="hidden" name="lines[{{ $index }}][product_unit_id]" data-unit value="{{ $line['product_unit_id'] ?? '' }}">
                                    <input type="hidden" name="lines[{{ $index }}][quantity]" data-qty value="{{ $line['quantity'] ?? 1 }}">
                                    <input type="hidden" name="lines[{{ $index }}][unit_price]" data-price value="{{ $line['unit_price'] ?? '' }}">
                                    <div class="sale-item-summary">
                                        <div class="sale-item-copy">
                                            <strong data-item-name></strong>
                                            <span data-item-detail></span>
                                        </div>
                                        <strong class="line-total-value" data-line>0</strong>
                                        <div class="sale-item-actions">
                                            <button class="secondary" type="button" data-edit>Modifier</button>
                                            <button class="secondary sale-remove-button" type="button" data-remove>Retirer</button>
                                        </div>
                                    </div>
                                    <p class="line-meta muted" data-stock></p>
                                </div>
                            @endforeach
                        </div>
                        <div class="sale-items-empty" id="sale-items-empty" hidden>Aucun article ajouté. Sélectionnez un produit et ajoutez-le à la vente.</div>
                        <div class="sale-items-footer">
                            <span>Le stock restant est recalculé automatiquement.</span>
                            <div><span>Total des articles</span><strong id="sale-lines-total">0</strong></div>
                        </div>
                        <div id="sale-warning" class="alert alert-bad sale-stock-warning" hidden>Le stock disponible ne suffit pas pour ces quantités. Réduisez-les ou choisissez un autre conditionnement.</div>
                    </section>

                    <section class="sale-card sale-payment-card" aria-labelledby="sale-payment-heading">
                        <div class="sale-section-head">
                            <div>
                                <h2 id="sale-payment-heading">Paiement et notes</h2>
                                <p>Encaissez le montant et enregistrez la transaction.</p>
                            </div>
                        </div>
                        <div class="form-grid sale-payment-fields">
                            @if ($canDiscount)
                                <label>Remise
                                    <input id="discount" name="discount" value="{{ old('discount', '0') }}" inputmode="decimal">
                                </label>
                            @endif
                            <label>Montant encaissé
                                <input id="amount_paid" name="amount_paid" value="{{ old('amount_paid', '0') }}" inputmode="decimal" @if ($isWalkInSelected) readonly @endif>
                            </label>
                            <label class="sale-payment-method">Mode de paiement
                                <select name="payment_method">
                                    @include('partials.payment-method-options', ['field' => 'payment_method', 'selected' => 'cash'])
                                </select>
                            </label>
                            <label><span>Référence de transaction <span class="muted">(facultatif)</span></span>
                                <input name="transaction_reference" value="{{ old('transaction_reference') }}" placeholder="Mobile money, bordereau…">
                            </label>
                            <label class="span-2"><span>Notes <span class="muted">(facultatif)</span></span>
                                <textarea name="notes" rows="3">{{ old('notes') }}</textarea>
                            </label>
                        </div>
                    </section>
                </div>

                <aside class="sale-side" aria-label="Récapitulatif de la vente">
                    <section class="sale-summary-card">
                        <h2>Récapitulatif</h2>
                        <div class="sale-summary-row">
                            <span>Sous-total</span>
                            <strong id="sale-subtotal">0</strong>
                        </div>
                        <div class="sale-summary-total">
                            <span>Total à payer</span>
                            <strong id="sale-total">0</strong>
                        </div>
                        <div id="credit-note" class="sale-summary-due" @if ($isWalkInSelected) hidden @endif>
                            <span>Reste à payer</span>
                            <strong id="sale-due">0</strong>
                        </div>
                        <button class="secondary sale-fill-button" type="button" id="fill-paid" @if ($isWalkInSelected) hidden @endif>Encaisser la totalité</button>
                    </section>
                    <div class="sale-submit">
                        <button type="submit">Enregistrer la vente</button>
                        <a class="btn secondary" href="{{ route('sales.index') }}">Annuler</a>
                        <p class="muted">Le stock sera mis à jour après l'enregistrement.</p>
                    </div>
                </aside>
            </div>
            <script type="application/json" id="sale-catalog">@json($catalog)</script>
        </form>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/vente.js') }}?v={{ filemtime(public_path('js/vente.js')) }}"></script>
@endpush
