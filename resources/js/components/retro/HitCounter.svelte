<script lang="ts">
    let { days }: { days: number } = $props();

    const digits = $derived(String(Math.max(0, days)).padStart(4, '0').split(''));
</script>

<div
    class="retro-shadow-sm flex items-center justify-between gap-3 rounded-sm border-2 border-ink bg-paper-2 px-3 py-2"
>
    <span class="text-xs font-bold text-ink-soft">
        Catatan berturut-turut
    </span>
    <div class="flex items-center gap-1" aria-label={`${days} hari berturut-turut`}>
        {#each digits as digit, idx (idx)}
            <span
                class="money-nums inline-flex h-7 w-5 items-center justify-center border border-ink bg-ink font-pixel text-xl leading-none text-mustard"
            >
                {digit}
            </span>
        {/each}
        <span class="ml-1 text-xs font-bold">hari</span>
    </div>
</div>
