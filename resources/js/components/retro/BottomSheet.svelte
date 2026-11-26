<script lang="ts">
    import type { Snippet } from 'svelte';
    import { fly, fade } from 'svelte/transition';
    import PixelIcon from './PixelIcon.svelte';

    let {
        open = $bindable(false),
        title,
        onclose,
        children,
    }: {
        open: boolean;
        title: string;
        onclose?: () => void;
        children?: Snippet;
    } = $props();

    let dragStartY = $state<number | null>(null);
    let dragOffsetY = $state(0);

    function close(): void {
        open = false;
        dragOffsetY = 0;
        dragStartY = null;
        onclose?.();
    }

    function handleKeydown(event: KeyboardEvent): void {
        if (event.key === 'Escape' && open) {
            event.preventDefault();
            close();
        }
    }

    function handleTouchStart(event: TouchEvent): void {
        dragStartY = event.touches[0]?.clientY ?? null;
    }

    function handleTouchMove(event: TouchEvent): void {
        if (dragStartY === null) {
            return;
        }
        const currentY = event.touches[0]?.clientY ?? dragStartY;
        const delta = currentY - dragStartY;
        if (delta > 0) {
            dragOffsetY = delta;
        }
    }

    function handleTouchEnd(): void {
        if (dragOffsetY > 80) {
            close();
        } else {
            dragOffsetY = 0;
        }
        dragStartY = null;
    }
</script>

<svelte:window onkeydown={handleKeydown} />

{#if open}
    <div
        class="fixed inset-0 z-50 flex items-end justify-center sm:items-center"
        role="dialog"
        aria-modal="true"
        aria-label={title}
    >
        <button
            type="button"
            tabindex="-1"
            aria-label="Tutup panel"
            onclick={close}
            transition:fade={{ duration: 150 }}
            class="fixed inset-0 bg-ink/50"
        ></button>

        <div
            transition:fly={{ y: 40, duration: 180 }}
            style:transform={dragOffsetY > 0
                ? `translateY(${dragOffsetY}px)`
                : undefined}
            class="retro-shadow relative z-10 max-h-[90dvh] w-full max-w-[540px] overflow-y-auto rounded-t-sm border-2 border-ink bg-paper-2 pb-[env(safe-area-inset-bottom)] sm:rounded-sm"
        >
            <div
                role="presentation"
                ontouchstart={handleTouchStart}
                ontouchmove={handleTouchMove}
                ontouchend={handleTouchEnd}
                class="flex cursor-grab items-center justify-between border-b-2 border-ink bg-mustard px-3 py-2 text-ink"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="inline-block h-1.5 w-6 border border-ink bg-paper-2"
                        aria-hidden="true"
                    ></span>
                    <h3 class="font-pixel text-xl leading-none uppercase">
                        {title}
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={close}
                    aria-label="Tutup"
                    class="flex h-8 w-8 items-center justify-center border-2 border-ink bg-paper-2 text-ink"
                >
                    <PixelIcon name="close" size={16} />
                </button>
            </div>

            <div class="p-4">
                {@render children?.()}
            </div>
        </div>
    </div>
{/if}
