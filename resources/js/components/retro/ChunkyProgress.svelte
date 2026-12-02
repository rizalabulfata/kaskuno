<script lang="ts">
    let {
        percentage,
        status = 'safe',
        segments = 12,
    }: {
        percentage: number;
        status?: 'safe' | 'warning' | 'over';
        segments?: number;
    } = $props();

    const clamped = $derived(Math.min(100, Math.max(0, percentage)));
    const filledCount = $derived(Math.round((clamped / 100) * segments));

    const fillClass = $derived(
        status === 'over'
            ? 'bg-brick'
            : status === 'warning'
              ? 'bg-mustard'
              : 'bg-teal',
    );
</script>

<div
    role="progressbar"
    aria-valuenow={clamped}
    aria-valuemin={0}
    aria-valuemax={100}
    class="frame grid bg-paper p-1"
    style="gap: var(--progress-gap); border-radius: var(--progress-radius);"
    style:grid-template-columns={`repeat(${segments}, minmax(0, 1fr))`}
>
    {#each Array.from({ length: segments }, (_, i) => i) as index (index)}
        <span
            class="h-3 {index < filledCount ? fillClass : 'bg-paper-2'}"
            style="border-radius: var(--progress-radius);"
        ></span>
    {/each}
</div>
