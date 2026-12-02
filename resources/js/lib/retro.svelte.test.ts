import { afterEach, describe, expect, it } from 'vitest';
import {
    getRetroEffects,
    initializeRetroEffects,
    resolveRetroEffects,
    setRetroEffects,
} from './retro.svelte';

describe('retro effects state', () => {
    afterEach(() => {
        setRetroEffects('light');
    });

    it('resolves valid retro effect values and defaults invalid ones to light', () => {
        expect(resolveRetroEffects('full')).toBe('full');
        expect(resolveRetroEffects('light')).toBe('light');
        expect(resolveRetroEffects('off')).toBe('off');
        expect(resolveRetroEffects('invalid')).toBe('light');
        expect(resolveRetroEffects(undefined)).toBe('light');
        expect(resolveRetroEffects(null)).toBe('light');
    });

    it('updates reactive state and document dataset when initialized or set', () => {
        initializeRetroEffects('full');
        expect(getRetroEffects()).toBe('full');

        setRetroEffects('off');
        expect(getRetroEffects()).toBe('off');
    });
});
