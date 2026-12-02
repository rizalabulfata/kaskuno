<script lang="ts">
    export type PixelIconName =
        | 'home'
        | 'list'
        | 'plus'
        | 'budget'
        | 'more'
        | 'close'
        | 'check'
        | 'settings'
        | 'wallet'
        | 'tag'
        | 'debt'
        | 'saving'
        | 'chart'
        | 'repeat'
        | 'users'
        | 'activity'
        | 'logout';

    let {
        name,
        size = 20,
        class: className = '',
    }: {
        name: PixelIconName;
        size?: number;
        class?: string;
    } = $props();
</script>

<svg
    width={size}
    height={size}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-linejoin="miter"
    aria-hidden="true"
    style="stroke-linecap: var(--icon-linecap, square); stroke-width: var(--icon-stroke, 2.25);"
    class={className}
>
    {#if name === 'home'}
        <path d="M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3V10.5Z" />
    {:else if name === 'list'}
        <path d="M4 6h2M10 6h10M4 12h2M10 12h10M4 18h2M10 18h10" />
    {:else if name === 'plus'}
        <path d="M12 5v14M5 12h14" />
    {:else if name === 'budget'}
        <rect x="3" y="4" width="18" height="16" />
        <path d="M7 14v-3M12 14V8M17 14v-5" />
    {:else if name === 'more'}
        <rect x="4" y="4" width="6" height="6" />
        <rect x="14" y="4" width="6" height="6" />
        <rect x="4" y="14" width="6" height="6" />
        <rect x="14" y="14" width="6" height="6" />
    {:else if name === 'close'}
        <path d="M6 6l12 12M18 6 6 18" />
    {:else if name === 'check'}
        <path d="m5 12 5 5L19 7" />
    {:else if name === 'settings'}
        <circle cx="12" cy="12" r="3" />
        <path
            d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"
        />
    {:else if name === 'wallet'}
        <rect x="3" y="5" width="18" height="14" />
        <path d="M15 10h6v4h-6z" />
    {:else if name === 'tag'}
        <path d="M4 4h7l9 9-7 7-9-9V4Z" />
        <circle cx="8.5" cy="8.5" r="1" fill="currentColor" />
    {:else if name === 'debt'}
        <path d="M7 7h11l-3-3M17 17H6l3 3" />
    {:else if name === 'saving'}
        <rect x="4" y="8" width="16" height="12" />
        <path d="M9 8V5h6v3M10 14h4" />
    {:else if name === 'chart'}
        <path d="M4 19V5M4 19h16M8 15l4-4 3 3 4-6" />
    {:else if name === 'repeat'}
        <path d="M4 9h13l-3-3M20 15H7l3 3" />
    {:else if name === 'users'}
        <circle cx="9" cy="8" r="3" />
        <path d="M3 19c0-3 2.5-5 6-5s6 2 6 5" />
        <circle cx="17" cy="9" r="2.5" />
        <path d="M16 14c2.5.4 5 2 5 5" />
    {:else if name === 'activity'}
        <path d="M3 12h4l3-7 4 14 3-7h4" />
    {:else if name === 'logout'}
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
        <path d="M16 17l5-5-5-5" />
        <path d="M21 12H9" />
    {/if}
</svg>
