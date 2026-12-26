const currency = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
});

const compactCurrency = new Intl.NumberFormat('es-MX', {
    style: 'currency',
    currency: 'MXN',
    notation: 'compact',
    maximumFractionDigits: 1,
});

const plainNumber = new Intl.NumberFormat('es-MX');

export function formatRecapCurrency(value) {
    return currency.format(Number(value ?? 0));
}

export function formatRecapCompact(value) {
    return compactCurrency.format(Number(value ?? 0));
}

export function formatRecapNumber(value) {
    return plainNumber.format(Number(value ?? 0));
}

export function formatRecapPercent(value) {
    return `${Number(value ?? 0).toFixed(1)}%`;
}
