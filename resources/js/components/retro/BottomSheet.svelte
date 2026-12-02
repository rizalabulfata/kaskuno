<script lang="ts">
    import type { Snippet } from 'svelte';
    import { tick } from 'svelte';
    import { fade, fly } from 'svelte/transition';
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

    const headingId = `sheet-title-${Math.random().toString(36).slice(2, 9)}`;

    let dragStartY = $state<number | null>(null);
    let dragOffsetY = $state(0);
    let panelEl = $state<HTMLDivElement | null>(null);
    let previousActiveElement: HTMLElement | null = null;

    function close(): void {
        open = false;
        dragOffsetY = 0;
        dragStartY = null;
        onclose?.();
    }

    function getFocusableElements(): HTMLElement[] {
        if (!panelEl) {
            return [];
        }

        const selector =
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

        return Array.from(panelEl.querySelectorAll<HTMLElement>(selector)).filter(
            (el) => el.offsetParent !== null || el === document.activeElement,
        );
    }

    function handleKeydown(event: KeyboardEvent): void {
        if (!open) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close();
            return;
        }

        if (event.key === 'Tab') {
            const focusable = getFocusableElements();
            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    }

    $effect(() => {
        if (typeof document === 'undefined') {
            return;
        }

        if (open) {
            previousActiveElement =
                document.activeElement instanceof HTMLElement
                    ? document.activeElement
                    : null;
            const prevOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';

            void tick().then(() => {
                if (!panelEl) {
                    return;
                }
                const focusable = getFocusableElements();
                if (focusable.length > 0) {
                    focusable[0].focus();
                } else {
                    panelEl.focus();
                }
            });

            return () => {
                document.body.style.overflow = prevOverflow;
                if (previousActiveElement && previousActiveElement.isConnected) {
                    previousActiveElement.focus();
                }
                previousActiveElement = null;
            };
        }
    });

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
        class="fixed inset-0 z-50 flex items-end justify-center md:items-stretch md:justify-end"
        role="dialog"
        aria-modal="true"
        aria-labelledby={headingId}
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
            bind:this={panelEl}
            tabindex="-1"
            transition:fly={{ y: 40, duration: 180 }}
            style:transform={dragOffsetY > 0
                ? `translateY(${dragOffsetY}px)`
                : undefined}
            class="retro-shadow relative z-10 flex max-h-[90dvh] w-full max-w-[540px] flex-col overflow-y-auto rounded-t-sm border-2 border-frame bg-paper-2 pb-[env(safe-area-inset-bottom)] focus:outline-none md:h-dvh md:max-h-dvh md:w-[420px] md:max-w-[420px] md:rounded-none md:border-y-0 md:border-r-0"
        >
            <div
                role="presentation"
                ontouchstart={handleTouchStart}
                ontouchmove={handleTouchMove}
                ontouchend={handleTouchEnd}
                class="sticky top-0 z-10 flex cursor-grab items-center justify-between border-b-2 border-frame bg-mustard px-3 py-2 text-ink md:cursor-default"
            >
                <div class="flex items-center gap-2">
                    <span
                        class="inline-block h-1.5 w-6 border border-ink bg-paper-2 md:hidden"
                        aria-hidden="true"
                    ></span>
                    <h3
                        id={headingId}
                        class="font-display text-xl leading-none uppercase"
                    >
                        {title}
                    </h3>
                </div>
                <button
                    type="button"
                    onclick={close}
                    aria-label="Tutup"
                    class="flex h-8 w-8 cursor-pointer items-center justify-center border-2 border-frame bg-paper-2 text-ink"
                >
                    <PixelIcon name="close" size={16} />
                </button>
            </div>

            <div class="flex-1 p-4">
                {@render children?.()}
            </div>
        </div>
    </div>
{/if}
