const form = document.getElementById('product-form');
const basePrice = form?.querySelector('[data-base-price]');
if (form && basePrice) {
    const decimals = Number(form.dataset.decimals || 0);
    const scale = 10 ** decimals;

    const toCents = (value) => {
        const normalized = String(value ?? '').replace(/[\s\u00a0\u202f]/g, '').replace(',', '.');
        if (!/^\d+(\.\d+)?$/.test(normalized)) return null;
        const [whole, fraction = ''] = normalized.split('.');
        const digits = (fraction + '0'.repeat(decimals)).slice(0, decimals);
        return (Number(whole) * scale) + Number(digits || 0);
    };

    const money = (cents) => (cents / scale).toLocaleString('fr-FR', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });

    const refresh = () => {
        const unit = toCents(basePrice.value);
        form.querySelectorAll('[data-pack]').forEach((row) => {
            const hint = row.querySelector('[data-pack-hint]');
            const price = row.querySelector('[data-pack-price]');
            const factor = Number(row.dataset.factor || 1);
            if (!hint) return;
            if (price.value.trim() !== '') {
                hint.textContent = 'Prix saisi pour ce conditionnement.';
                return;
            }
            hint.textContent = unit === null
                ? 'Laissez vide pour calculer le prix à partir de l\'unité.'
                : `Si le prix reste vide : ${money(unit * factor)}.`;
        });
    };

    basePrice.addEventListener('input', refresh);
    form.querySelectorAll('[data-pack-price]').forEach((input) => input.addEventListener('input', refresh));
    refresh();
}
