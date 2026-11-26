import { describe, expect, it } from 'vitest';
import {
    formatDate,
    formatMoney,
    formatSignedMoney,
    MAX_AMOUNT,
    parseMoneyInput,
} from './format';

describe('formatMoney', () => {
    it('formats integer Rupiah amounts with thousand separators', () => {
        expect(formatMoney(0)).toBe('Rp 0');
        expect(formatMoney(1250000)).toBe('Rp 1.250.000');
        expect(formatMoney(-50000)).toBe('-Rp 50.000');
        expect(formatMoney(1250000, false)).toBe('1.250.000');
    });

    it('formats signed money with plus for positive amounts', () => {
        expect(formatSignedMoney(25000)).toBe('+Rp 25.000');
        expect(formatSignedMoney(0)).toBe('Rp 0');
        expect(formatSignedMoney(-25000)).toBe('-Rp 25.000');
    });
});

describe('parseMoneyInput', () => {
    it('parses formatted strings into integer Rupiah', () => {
        expect(parseMoneyInput('Rp 1.250.000')).toBe(1250000);
        expect(parseMoneyInput('50000')).toBe(50000);
        expect(parseMoneyInput('')).toBeNull();
        expect(parseMoneyInput('abc')).toBeNull();
        expect(parseMoneyInput(String(MAX_AMOUNT + 1))).toBeNull();
    });
});

describe('formatDate', () => {
    it('formats YYYY-MM-DD in Indonesian short format', () => {
        expect(formatDate('2026-11-26')).toContain('2026');
        expect(formatDate('2026-11-26')).toContain('26');
    });
});
