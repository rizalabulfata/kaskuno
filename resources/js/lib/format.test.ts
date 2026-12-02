import { describe, expect, it } from 'vitest';
import {
    formatDate,
    formatMoney,
    formatMoneyInput,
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

describe('formatMoneyInput', () => {
    it('formats raw digits and numbers with Indonesian thousand separators', () => {
        expect(formatMoneyInput('1250000')).toBe('1.250.000');
        expect(formatMoneyInput(50000)).toBe('50.000');
        expect(formatMoneyInput('0')).toBe('');
        expect(formatMoneyInput('0', { allowZero: true })).toBe('0');
        expect(formatMoneyInput('abc')).toBe('');
    });
});

describe('formatDate', () => {
    it('formats YYYY-MM-DD in Indonesian short format', () => {
        expect(formatDate('2026-11-26')).toContain('2026');
        expect(formatDate('2026-11-26')).toContain('26');
    });
});
