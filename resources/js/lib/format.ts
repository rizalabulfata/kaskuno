export const MAX_AMOUNT = 9_999_999_999_999;

const idNumberFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

const shortDateFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
});

const dayHeaderFormatter = new Intl.DateTimeFormat('id-ID', {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

/**
 * Format an integer Rupiah amount (e.g. 1250000 -> "Rp 1.250.000").
 */
export function formatMoney(amount: number, withPrefix = true): string {
    const safeInt = Math.trunc(amount);
    const isNegative = safeInt < 0;
    const formatted = idNumberFormatter.format(Math.abs(safeInt));
    const prefix = withPrefix ? 'Rp ' : '';

    return `${isNegative ? '-' : ''}${prefix}${formatted}`;
}

/**
 * Format an integer Rupiah amount with an explicit "+" for positive values.
 */
export function formatSignedMoney(amount: number, withPrefix = true): string {
    const safeInt = Math.trunc(amount);
    if (safeInt > 0) {
        return `+${formatMoney(safeInt, withPrefix)}`;
    }

    return formatMoney(safeInt, withPrefix);
}

/**
 * Parse a user-entered Rupiah string into a non-negative integer.
 * Returns null if empty or invalid.
 */
export function parseMoneyInput(input: string): number | null {
    const digits = input.replace(/[^\d]/g, '');
    if (digits === '') {
        return null;
    }

    const parsed = Number.parseInt(digits, 10);
    if (!Number.isSafeInteger(parsed) || parsed > MAX_AMOUNT) {
        return null;
    }

    return parsed;
}

/**
 * Format a numeric or raw string input as Indonesian thousands-separated Rupiah (without "Rp ").
 */
export function formatMoneyInput(
    value: string | number,
    options: { allowZero?: boolean } = {},
): string {
    const parsed =
        typeof value === 'number'
            ? Math.max(0, Math.min(MAX_AMOUNT, Math.trunc(value)))
            : parseMoneyInput(value);

    if (parsed === null) {
        return '';
    }

    if (parsed === 0 && !options.allowZero) {
        return '';
    }

    return formatMoney(parsed, false);
}

/**
 * Format an ISO date string (YYYY-MM-DD) as "26 Nov 2026".
 */
export function formatDate(isoDate: string): string {
    const date = parseLocalDate(isoDate);

    return shortDateFormatter.format(date);
}

/**
 * Format an ISO date string (YYYY-MM-DD) for transaction group headers.
 */
export function formatDayHeader(isoDate: string): string {
    const date = parseLocalDate(isoDate);

    return dayHeaderFormatter.format(date);
}

function parseLocalDate(isoDate: string): Date {
    const [year, month, day] = isoDate
        .split('-')
        .map((n) => Number.parseInt(n, 10));

    return new Date(year, (month || 1) - 1, day || 1);
}
