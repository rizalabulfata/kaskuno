import { describe, expect, it } from 'vitest';
import { userChipTone, userInitials } from './workspace';

describe('workspace helpers', () => {
    it('computes 2-letter uppercase initials with fallback', () => {
        expect(userInitials('Budi Santoso')).toBe('BS');
        expect(userInitials('Raka')).toBe('RA');
        expect(userInitials('  ')).toBe('?');
        expect(userInitials(null)).toBe('?');
    });

    it('returns deterministic chip tone classes for user IDs', () => {
        expect(userChipTone(1)).toBe(userChipTone(6));
        expect(userChipTone(2)).not.toBe(userChipTone(3));
        expect(userChipTone(null)).toBe('bg-paper text-ink-soft');
    });
});
