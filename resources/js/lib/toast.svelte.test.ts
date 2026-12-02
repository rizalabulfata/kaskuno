import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { mapFlashToastVariant } from './flash-toast';
import {
    clearAllRetroToasts,
    dismissRetroToast,
    getRetroToast,
    getRetroToasts,
    showRetroToast,
} from './toast.svelte';

describe('retro toast queue', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        clearAllRetroToasts();
    });

    afterEach(() => {
        clearAllRetroToasts();
        vi.useRealTimers();
    });

    it('queues up to 3 toasts and evicts the oldest when a 4th arrives', () => {
        showRetroToast('Satu');
        showRetroToast('Dua');
        showRetroToast('Tiga');
        showRetroToast('Empat');

        expect(getRetroToasts().map((t) => t.message)).toEqual([
            'Dua',
            'Tiga',
            'Empat',
        ]);
        expect(getRetroToast()?.message).toBe('Empat');
    });

    it('dismisses a specific toast by id', () => {
        const firstId = showRetroToast('Pertama');
        showRetroToast('Kedua');

        dismissRetroToast(firstId);

        expect(getRetroToasts().map((t) => t.message)).toEqual(['Kedua']);
    });

    it('auto-dismisses toasts after their duration expires', () => {
        showRetroToast('Sementara', { durationMs: 1000 });
        expect(getRetroToasts()).toHaveLength(1);

        vi.advanceTimersByTime(1000);
        expect(getRetroToasts()).toHaveLength(0);
    });

    it('maps flash toast variants to retro toast variants', () => {
        expect(mapFlashToastVariant('success')).toBe('success');
        expect(mapFlashToastVariant('info')).toBe('info');
        expect(mapFlashToastVariant('warning')).toBe('warning');
        expect(mapFlashToastVariant('error')).toBe('danger');
    });
});
