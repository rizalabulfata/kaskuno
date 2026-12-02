import { router } from '@inertiajs/svelte';
import { showRetroToast, type RetroToastItem } from '@/lib/toast.svelte';
import type { FlashToast } from '@/types/ui';

export function mapFlashToastVariant(
    type: FlashToast['type'],
): RetroToastItem['variant'] {
    if (type === 'error') {
        return 'danger';
    }

    return type;
}

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        showRetroToast(data.message, {
            variant: mapFlashToastVariant(data.type),
        });
    });
}
