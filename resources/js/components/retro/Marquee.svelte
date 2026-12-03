<script lang="ts">
    let { text }: { text: string } = $props();

    let paused = $state(false);

    $effect(() => {
        if (typeof document === 'undefined') {
            return;
        }
        const onVisibilityChange = (): void => {
            paused = document.hidden;
        };
        document.addEventListener('visibilitychange', onVisibilityChange);
        return () =>
            document.removeEventListener(
                'visibilitychange',
                onVisibilityChange,
            );
    });
</script>

<div
    class="frame radius-theme overflow-hidden bg-ink py-1 text-xs font-bold text-paper-2"
    style="display: var(--marquee); contain: layout paint;"
>
    <div
        class="marquee-track flex w-max gap-8 whitespace-nowrap"
        style:animation-play-state={paused ? 'paused' : undefined}
    >
        <span>{text}</span>
        <span aria-hidden="true">{text}</span>
    </div>
</div>

<style>
    @keyframes kaskuno-marquee {
        0% {
            transform: translateX(0);
        }
        100% {
            transform: translateX(-50%);
        }
    }

    .marquee-track {
        will-change: transform;
        animation: kaskuno-marquee 22s linear infinite;
    }

    .marquee-track:hover,
    .marquee-track:active {
        animation-play-state: paused;
    }

    @media (prefers-reduced-motion: reduce) {
        .marquee-track {
            animation: none;
        }
    }
</style>
