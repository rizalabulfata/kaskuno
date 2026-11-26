import type { RetroEffects } from '@/types';

let currentEffects = $state<RetroEffects>('light');

export function getRetroEffects(): RetroEffects {
    return currentEffects;
}

export function setRetroEffects(mode: RetroEffects): void {
    currentEffects = mode;
    if (typeof document !== 'undefined') {
        document.documentElement.dataset.retro = mode;
    }
}

export function initializeRetroEffects(mode: RetroEffects = 'light'): void {
    setRetroEffects(mode);
}
