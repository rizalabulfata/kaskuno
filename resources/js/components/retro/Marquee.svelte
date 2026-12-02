<script lang="ts">
    let { text }: { text: string } = $props();
</script>

<div
    class="frame radius-theme overflow-hidden bg-ink py-1 text-xs font-bold text-paper-2"
    style="display: var(--marquee);"
>
    <div class="marquee-track flex w-max gap-8 whitespace-nowrap">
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
