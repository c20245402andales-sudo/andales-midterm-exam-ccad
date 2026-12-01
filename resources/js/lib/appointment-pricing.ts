export function priceToCents(value: number | string): number {
    const normalized = String(value).trim();
    const match = normalized.match(/^(-?\d+)(?:\.(\d{1,2}))?$/);

    if (!match) {
        return 0;
    }

    const pesos = Number(match[1]);
    const centavos = (match[2] ?? '').padEnd(2, '0');

    return pesos * 100 + Number(centavos || 0);
}

export function centsToPesoString(cents: number): string {
    const sign = cents < 0 ? '-' : '';
    const absolute = Math.abs(cents);

    return `${sign}₱${Math.floor(absolute / 100).toLocaleString('en-PH')}.${String(absolute % 100).padStart(2, '0')}`;
}

export function formatPeso(value: number | string): string {
    return centsToPesoString(priceToCents(value));
}

export function sumPrices(values: Array<number | string>): string {
    return centsToPesoString(values.reduce((total, value) => total + priceToCents(value), 0));
}
