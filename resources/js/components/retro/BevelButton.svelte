<script lang="ts">
    import type { Snippet } from 'svelte';
    import type { HTMLButtonAttributes } from 'svelte/elements';

    type ButtonVariant = 'primary' | 'danger' | 'accent' | 'ghost';

    let {
        variant = 'primary',
        loading = false,
        disabled = false,
        type = 'button',
        class: className = '',
        children,
        ...rest
    }: {
        variant?: ButtonVariant;
        loading?: boolean;
        disabled?: boolean;
        class?: string;
        children?: Snippet;
    } & HTMLButtonAttributes = $props();

    const variantClasses: Record<ButtonVariant, string> = {
        primary: 'bg-teal text-primary-foreground bevel',
        danger: 'bg-brick text-primary-foreground bevel',
        accent: 'bg-mustard text-accent-foreground bevel',
        ghost: 'bg-paper-2 text-ink elevate-sm hover:bg-secondary',
    };
</script>

<button
    {type}
    disabled={disabled || loading}
    aria-busy={loading}
    class="frame radius-theme inline-flex min-h-11 items-center justify-center gap-2 px-4 py-2 text-sm font-bold tracking-tight transition-transform duration-75 active:translate-y-0.5 disabled:cursor-not-allowed disabled:opacity-55 {variantClasses[
        variant
    ]} {className}"
    {...rest}
>
    {#if loading}
        <span
            class="inline-block h-3 w-3 animate-pulse border-2 border-current bg-current/30"
            aria-hidden="true"
        ></span>
    {/if}
    {@render children?.()}
</button>
