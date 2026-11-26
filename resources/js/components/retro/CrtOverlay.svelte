<script lang="ts">
    import { getRetroEffects } from '@/lib/retro.svelte';

    const effects = $derived(getRetroEffects());
</script>

{#if effects !== 'off'}
    <div
        aria-hidden="true"
        class="pointer-events-none fixed inset-0 z-40 {effects === 'full'
            ? 'opacity-[0.06]'
            : 'opacity-[0.025]'}"
        style="background-image: repeating-linear-gradient(0deg, var(--ink) 0px, var(--ink) 1px, transparent 1px, transparent 3px);"
    ></div>
{/if}
