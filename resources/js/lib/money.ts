export function formatMoney(
    minor: number | null | undefined,
    currency: string | null | undefined,
    locale: string = 'en-GH',
): string {
    if (minor === null || minor === undefined) return '';
    const code = (currency ?? 'GHS').toUpperCase();
    try {
        return new Intl.NumberFormat(locale, {
            style: 'currency',
            currency: code,
            currencyDisplay: 'narrowSymbol',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(minor / 100);
    } catch {
        return `${code} ${(minor / 100).toFixed(2)}`;
    }
}

export function formatMoneyCompact(
    minor: number | null | undefined,
    currency: string | null | undefined,
    locale: string = 'en-GH',
): string {
    if (minor === null || minor === undefined) return '';
    const code = (currency ?? 'GHS').toUpperCase();
    try {
        return new Intl.NumberFormat(locale, {
            style: 'currency',
            currency: code,
            currencyDisplay: 'narrowSymbol',
            notation: 'compact',
            maximumFractionDigits: 1,
        }).format(minor / 100);
    } catch {
        return `${code} ${(minor / 100).toFixed(0)}`;
    }
}
