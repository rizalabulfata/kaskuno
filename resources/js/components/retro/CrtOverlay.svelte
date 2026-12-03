<script lang="ts">
    import { getRetroEffects } from '@/lib/retro.svelte';

    const effects = $derived(getRetroEffects());
</script>

{#if effects !== 'off'}
    <div
        aria-hidden="true"
        class="pointer-events-none fixed inset-0 z-40"
        style="contain: strict; background-image: var(--fx-image); opacity: {effects === 'full'
            ? 'var(--fx-opacity-full)'
            : 'var(--fx-opacity-light)'};"
    ></div>
{/if}
