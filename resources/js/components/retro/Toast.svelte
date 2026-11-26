<script lang="ts">
    import { fly } from 'svelte/transition';
    import { dismissRetroToast, getRetroToast } from '@/lib/toast.svelte';
    import PixelIcon from './PixelIcon.svelte';

    const toast = $derived(getRetroToast());

    const variantColors = {
        info: 'bg-paper-2 text-ink',
        success: 'bg-olive text-primary-foreground',
        warning: 'bg-mustard text-ink',
        danger: 'bg-brick text-primary-foreground',
    };
</script>

<div
    class="pointer-events-none fixed inset-x-0 bottom-20 z-50 flex justify-center px-4"
    aria-live="polite"
>
    {#if toast}
        <div
            transition:fly={{ y: 16, duration: 150 }}
            role="status"
            class="retro-shadow pointer-events-auto flex w-full max-w-[480px] items-center justify-between gap-3 rounded-sm border-2 border-ink px-3 py-2.5 text-sm font-bold {variantColors[
                toast.variant
            ]}"
        >
            <span class="min-w-0 flex-1">{toast.message}</span>

            <div class="flex shrink-0 items-center gap-2">
                {#if toast.onUndo}
                    <button
                        type="button"
                        onclick={() => {
                            toast.onUndo?.();
                            dismissRetroToast();
                        }}
                        class="min-h-8 border-2 border-ink bg-paper-2 px-2.5 py-1 text-xs font-bold text-ink uppercase"
                    >
                        {toast.undoLabel ?? 'Urungkan'}
                    </button>
                {/if}
                <button
                    type="button"
                    onclick={dismissRetroToast}
                    aria-label="Tutup notifikasi"
                    class="flex h-7 w-7 items-center justify-center border border-ink bg-paper-2 text-ink"
                >
                    <PixelIcon name="close" size={14} />
                </button>
            </div>
        </div>
    {/if}
</div>
