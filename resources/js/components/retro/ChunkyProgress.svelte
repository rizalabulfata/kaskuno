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
    class="grid gap-1 border-2 border-ink bg-paper p-1"
    style:grid-template-columns={`repeat(${segments}, minmax(0, 1fr))`}
>
    {#each Array.from({ length: segments }, (_, i) => i) as index (index)}
        <span
            class="h-3 border border-ink {index < filledCount
                ? fillClass
                : 'bg-paper-2'}"
        ></span>
    {/each}
</div>
