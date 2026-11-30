const catalogNode = document.getElementById('sale-catalog');
if (catalogNode) {
    const catalog = JSON.parse(catalogNode.textContent);
    const form = document.getElementById('sale-app');
    const lines = document.getElementById('sale-lines');
    const customer = document.getElementById('customer_id');
    const discount = document.getElementById('discount');
    const paid = document.getElementById('amount_paid');
    const totalNode = document.getElementById('sale-total');
    const subtotalNode = document.getElementById('sale-subtotal');
    const linesTotalNode = document.getElementById('sale-lines-total');
    const lineCountNode = document.getElementById('sale-line-count');
    const emptyLines = document.getElementById('sale-items-empty');
    const dueNode = document.getElementById('sale-due');
    const warning = document.getElementById('sale-warning');
    const composerProduct = document.getElementById('sale-product');
    const composerUnit = document.getElementById('sale-unit');
    const composerQuantity = document.getElementById('sale-quantity');
    const composerPrice = document.getElementById('sale-price');
    const composerError = document.getElementById('sale-composer-error');
    const addLineButton = document.getElementById('add-line');
    const cancelEditButton = document.getElementById('cancel-sale-edit');
    const walkInNote = document.getElementById('walkin-note');
    const closeWalkInNote = walkInNote?.querySelector('.sale-note-close');
    const creditNote = document.getElementById('credit-note');
    const fillPaidButton = document.getElementById('fill-paid');
    const walkInId = customer?.dataset.walkin || '';
    let showWalkInNote = false;
    let walkInNoteDismissed = false;
    let editingRow = null;
    const decimals = Number(form?.dataset.decimals || 0);
    const scale = 10 ** decimals;

    const money = (cents) => (cents / scale).toLocaleString('fr-FR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

    const plain = (cents) => {
        const sign = cents < 0 ? '-' : '';
        const abs = Math.abs(cents);
        const whole = Math.trunc(abs / scale);
        if (decimals === 0) return sign + String(whole);
        return sign + whole + '.' + String(abs % scale).padStart(decimals, '0');
    };

    const toCents = (value) => {
        const normalized = String(value ?? '').replace(/[\s\u00a0\u202f]/g, '').replace(',', '.');
        if (!/^-?\d+(\.\d+)?$/.test(normalized)) return 0;
        const negative = normalized.startsWith('-');
        const [whole, fraction = ''] = normalized.replace('-', '').split('.');
        const digits = (fraction + '0'.repeat(decimals)).slice(0, decimals);
        const cents = (Number(whole) * scale) + Number(digits || 0);
        return negative ? -cents : cents;
    };

    const cartRows = () => [...lines.querySelectorAll('.sale-line[data-sale-item]')];
    const productOf = (row) => catalog.find((item) => String(item.id) === String(row.querySelector('[data-product]').value));
    const unitOf = (row) => productOf(row)?.units.find((unit) => String(unit.id) === String(row.querySelector('[data-unit]').value));
    const normalizeCartRow = (row) => {
        const product = productOf(row);
        const currentUnit = product?.units.find((unit) => String(unit.id) === String(row.querySelector('[data-unit]').value));
        const unit = currentUnit || product?.units[0];
        if (unit) {
            row.querySelector('[data-unit]').value = unit.id;
            if (row.querySelector('[data-price]').value.trim() === '') {
                row.querySelector('[data-price]').value = unit.price;
            }
        }
    };

    const clearComposerError = () => {
        if (!composerError) return;
        composerError.hidden = true;
        composerError.textContent = '';
    };

    const showComposerError = (message) => {
        if (!composerError) return;
        composerError.textContent = message;
        composerError.hidden = false;
    };

    const fillComposerUnits = (preservePrice, selectedUnitId) => {
        const product = catalog.find((item) => String(item.id) === String(composerProduct.value));
        const wanted = selectedUnitId || composerUnit.value;
        composerUnit.innerHTML = '';
        (product?.units || []).forEach((unit) => {
            const option = document.createElement('option');
            option.value = unit.id;
            option.textContent = `${unit.name} (×${unit.factor})`;
            option.dataset.price = unit.price;
            option.dataset.factor = unit.factor;
            composerUnit.appendChild(option);
        });
        if (wanted && [...composerUnit.options].some((option) => option.value === String(wanted))) {
            composerUnit.value = String(wanted);
        }
        const selected = composerUnit.selectedOptions[0];
        if (!preservePrice || composerPrice.value.trim() === '') {
            composerPrice.value = selected?.dataset.price || '';
        }
    };

    const setRowField = (row, field, value) => {
        row.querySelector(`[data-${field}]`).value = value;
    };

    const renderLine = (row, taken) => {
        const product = productOf(row);
        const unit = unitOf(row);
        const qty = Math.max(0, parseInt(row.querySelector('[data-qty]').value, 10) || 0);
        const used = taken[String(product?.id || '')] || 0;
        const available = Number(product?.stock || 0);
        const hint = row.querySelector('[data-stock]');

        row.querySelector('[data-item-name]').textContent = product
            ? `${product.name} — ${product.stock} ${product.unit}`
            : '';
        row.querySelector('[data-item-detail]').textContent = product && unit
            ? `${unit.name} (×${unit.factor}) · Qté : ${qty}`
            : '';
        row.querySelector('[data-line]').textContent = money(toCents(row.querySelector('[data-price]').value) * qty);
        row.dataset.take = String(qty * Number(unit?.factor || 1));

        if (!product) {
            hint.textContent = '';
            row.classList.remove('is-short');
            return;
        }
        if (used > available) {
            row.classList.add('is-short');
            hint.textContent = `Stock insuffisant : ${available} ${product.unit} disponibles pour ${used} demandés sur ce produit.`;
        } else {
            row.classList.remove('is-short');
            hint.textContent = `Sortie de ${row.dataset.take} ${product.unit}. Il resterait ${available - used} ${product.unit}.`;
        }
    };

    const recalc = () => {
        const rows = cartRows();
        const taken = {};
        let short = false;
        let subtotal = 0;

        rows.forEach((row) => {
            const product = productOf(row);
            const qty = Math.max(0, parseInt(row.querySelector('[data-qty]').value, 10) || 0);
            const take = qty * Number(unitOf(row)?.factor || 1);
            const key = String(product?.id || '');
            taken[key] = (taken[key] || 0) + take;
        });

        rows.forEach((row) => {
            renderLine(row, taken);
            if (row.classList.contains('is-short')) short = true;
            const qty = Math.max(0, parseInt(row.querySelector('[data-qty]').value, 10) || 0);
            subtotal += toCents(row.querySelector('[data-price]').value) * qty;
        });

        if (warning) warning.hidden = !short;
        if (emptyLines) emptyLines.hidden = rows.length > 0;
        if (lineCountNode) lineCountNode.textContent = String(rows.length);

        const rebate = Math.min(subtotal, Math.max(0, toCents(discount?.value)));
        const total = Math.max(0, subtotal - rebate);
        const walkIn = customer && String(customer.value) === String(walkInId);
        if (walkIn && paid) paid.value = plain(total);
        const received = toCents(paid?.value);
        if (subtotalNode) subtotalNode.textContent = money(subtotal);
        if (linesTotalNode) linesTotalNode.textContent = money(subtotal);
        if (totalNode) totalNode.textContent = money(total);
        if (dueNode) dueNode.textContent = money(Math.max(0, total - received));
        if (walkInNote) walkInNote.hidden = !walkIn || !showWalkInNote || walkInNoteDismissed;
        if (creditNote) creditNote.hidden = walkIn;
        if (fillPaidButton) fillPaidButton.hidden = walkIn;
        if (paid) paid.readOnly = Boolean(walkIn);
    };

    const reindex = () => {
        cartRows().forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((field) => {
                field.name = field.name.replace(/lines\[\d+]/, `lines[${index}]`);
            });
        });
    };

    const makeSaleLine = (index, values) => {
        const row = document.createElement('div');
        row.className = 'sale-line';
        row.dataset.saleItem = '';
        const fields = [
            ['product_id', 'product', values.productId],
            ['product_unit_id', 'unit', values.unitId],
            ['quantity', 'qty', values.quantity],
            ['unit_price', 'price', values.price],
        ];
        fields.forEach(([name, marker, value]) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = `lines[${index}][${name}]`;
            input.dataset[marker] = '';
            input.value = value;
            row.appendChild(input);
        });

        const summary = document.createElement('div');
        summary.className = 'sale-item-summary';
        const copy = document.createElement('div');
        copy.className = 'sale-item-copy';
        const name = document.createElement('strong');
        name.dataset.itemName = '';
        const detail = document.createElement('span');
        detail.dataset.itemDetail = '';
        copy.append(name, detail);

        const lineTotal = document.createElement('strong');
        lineTotal.className = 'line-total-value';
        lineTotal.dataset.line = '';

        const actions = document.createElement('div');
        actions.className = 'sale-item-actions';
        const edit = document.createElement('button');
        edit.className = 'secondary';
        edit.type = 'button';
        edit.dataset.edit = '';
        edit.textContent = 'Modifier';
        const remove = document.createElement('button');
        remove.className = 'secondary sale-remove-button';
        remove.type = 'button';
        remove.dataset.remove = '';
        remove.textContent = 'Retirer';
        actions.append(edit, remove);
        summary.append(copy, lineTotal, actions);

        const stock = document.createElement('p');
        stock.className = 'line-meta muted';
        stock.dataset.stock = '';
        row.append(summary, stock);
        bindCartRow(row);
        return row;
    };

    const bindCartRow = (row) => {
        row.querySelector('[data-edit]')?.addEventListener('click', () => {
            editingRow = row;
            composerProduct.value = row.querySelector('[data-product]').value;
            fillComposerUnits(true, row.querySelector('[data-unit]').value);
            composerQuantity.value = row.querySelector('[data-qty]').value;
            composerPrice.value = row.querySelector('[data-price]').value;
            addLineButton.textContent = 'Mettre à jour';
            cancelEditButton.hidden = false;
            clearComposerError();
            composerProduct.focus();
            document.getElementById('sale-composer').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
        row.querySelector('[data-remove]')?.addEventListener('click', () => {
            if (editingRow === row) cancelEdit();
            row.remove();
            reindex();
            recalc();
        });
    };

    const cancelEdit = () => {
        editingRow = null;
        addLineButton.textContent = 'Ajouter';
        cancelEditButton.hidden = true;
        clearComposerError();
        composerProduct.value = String(catalog[0]?.id || '');
        composerQuantity.value = '1';
        fillComposerUnits(false);
    };

    const readComposer = () => {
        const quantity = Number(composerQuantity.value);
        const price = composerPrice.value.trim();
        if (!composerProduct.value || !composerUnit.value) {
            return { error: 'Sélectionnez un produit et son conditionnement.' };
        }
        if (!Number.isInteger(quantity) || quantity < 1 || quantity > 100000) {
            return { error: 'La quantité doit être un nombre entier entre 1 et 100 000.' };
        }
        if (!price || price.length > 20 || !/^-?\d+([.,]\d+)?$/.test(price.replace(/[\s\u00a0\u202f]/g, ''))) {
            return { error: 'Saisissez un prix unitaire valide.' };
        }
        return {
            values: {
                productId: composerProduct.value,
                unitId: composerUnit.value,
                quantity: String(quantity),
                price,
            },
        };
    };

    composerProduct?.addEventListener('change', () => {
        fillComposerUnits(false);
        clearComposerError();
    });
    composerUnit?.addEventListener('change', () => {
        const selected = composerUnit.selectedOptions[0];
        composerPrice.value = selected?.dataset.price || '';
        clearComposerError();
    });
    composerQuantity?.addEventListener('input', clearComposerError);
    composerPrice?.addEventListener('input', clearComposerError);
    document.querySelectorAll('[data-qty-step]').forEach((button) => {
        button.addEventListener('click', () => {
            const current = Number.parseInt(composerQuantity.value, 10) || 1;
            const step = Number(button.dataset.qtyStep);
            composerQuantity.value = String(Math.min(100000, Math.max(1, current + step)));
            clearComposerError();
        });
    });

    addLineButton?.addEventListener('click', () => {
        const result = readComposer();
        if (result.error) {
            showComposerError(result.error);
            return;
        }
        if (editingRow) {
            Object.entries({
                product: result.values.productId,
                unit: result.values.unitId,
                qty: result.values.quantity,
                price: result.values.price,
            }).forEach(([field, value]) => setRowField(editingRow, field, value));
            cancelEdit();
        } else {
            lines.appendChild(makeSaleLine(cartRows().length, result.values));
            reindex();
        }
        recalc();
        composerQuantity.value = '1';
        clearComposerError();
    });

    cancelEditButton?.addEventListener('click', cancelEdit);
    document.getElementById('focus-sale-composer')?.addEventListener('click', () => {
        if (editingRow) cancelEdit();
        composerProduct.focus();
    });

    cartRows().forEach((row) => {
        normalizeCartRow(row);
        bindCartRow(row);
    });
    composerProduct && fillComposerUnits(false);
    discount?.addEventListener('input', recalc);
    customer?.addEventListener('change', () => {
        showWalkInNote = String(customer.value) === String(walkInId);
        walkInNoteDismissed = false;
        recalc();
    });
    paid?.addEventListener('input', recalc);
    closeWalkInNote?.addEventListener('click', () => {
        walkInNoteDismissed = true;
        walkInNote.hidden = true;
    });

    document.getElementById('fill-paid')?.addEventListener('click', () => {
        recalc();
        if (!paid || paid.readOnly) return;
        let subtotal = 0;
        cartRows().forEach((row) => {
            const qty = Math.max(0, parseInt(row.querySelector('[data-qty]').value, 10) || 0);
            subtotal += toCents(row.querySelector('[data-price]').value) * qty;
        });
        const rebate = Math.min(subtotal, Math.max(0, toCents(discount?.value)));
        paid.value = plain(Math.max(0, subtotal - rebate));
        recalc();
    });

    form?.addEventListener('submit', (event) => {
        recalc();
        if (editingRow) {
            event.preventDefault();
            showComposerError('Terminez ou annulez la modification de l’article avant d’enregistrer la vente.');
            return;
        }
        if (cartRows().length === 0) {
            event.preventDefault();
            showComposerError('Ajoutez au moins un article avant d’enregistrer la vente.');
            composerProduct.focus();
            return;
        }
        if (lines.querySelector('.is-short')) {
            event.preventDefault();
            warning.hidden = false;
        }
    });

    recalc();
}
