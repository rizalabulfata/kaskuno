<script lang="ts">
    import type { Snippet } from 'svelte';
    import PixelIcon from './PixelIcon.svelte';

    type TitleTone = 'teal' | 'mustard' | 'brick' | 'olive' | 'plum' | 'ink';

    let {
        title,
        tone = 'teal',
        closable = false,
        onclose,
        class: className = '',
        bodyClass = 'p-4',
        headerRight,
        children,
    }: {
        title: string;
        tone?: TitleTone;
        closable?: boolean;
        onclose?: () => void;
        class?: string;
        bodyClass?: string;
        headerRight?: Snippet;
        children?: Snippet;
    } = $props();

    const toneClasses: Record<TitleTone, string> = {
        teal: 'bg-teal text-primary-foreground',
        mustard: 'bg-mustard text-ink',
        brick: 'bg-brick text-primary-foreground',
        olive: 'bg-olive text-primary-foreground',
        plum: 'bg-plum text-primary-foreground',
        ink: 'bg-ink text-paper-2',
    };
</script>

<section
    class="frame elevate radius-theme overflow-hidden bg-paper-2 {className}"
>
    <header
        style={tone === 'teal'
            ? 'background: var(--titlebar-bg); color: var(--titlebar-fg);'
            : undefined}
        class="flex items-center justify-between gap-2 border-b-[length:var(--bw)] border-frame px-3 py-1.5 {tone ===
        'teal'
            ? ''
            : toneClasses[tone]}"
    >
        <div class="flex min-w-0 items-center gap-2">
            <span
                class="flex shrink-0 items-center gap-1"
                style="display: var(--chrome-dots);"
                aria-hidden="true"
            >
                <span class="inline-block h-2.5 w-2.5 border border-frame bg-paper-2"></span>
                <span class="inline-block h-2.5 w-2.5 border border-frame bg-paper-2"></span>
            </span>
            <h2
                class="font-display truncate text-lg leading-none"
            >
                {title}
            </h2>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            {@render headerRight?.()}
            {#if closable}
                <button
                    type="button"
                    onclick={onclose}
                    aria-label="Tutup"
                    class="flex h-6 w-6 items-center justify-center border border-frame bg-paper-2 text-ink transition-transform active:translate-y-0.5"
                >
                    <PixelIcon name="close" size={14} />
                </button>
            {:else}
                <span
                    class="h-2.5 w-2.5 border border-frame bg-paper-2"
                    style="display: var(--chrome-dots);"
                    aria-hidden="true"
                ></span>
            {/if}
        </div>
    </header>

    <div class={bodyClass}>
        {@render children?.()}
    </div>
</section>
