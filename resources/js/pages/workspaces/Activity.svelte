<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDayHeader } from '@/lib/format';
    import { dashboard } from '@/routes';
    import { index as activityIndex } from '@/routes/workspaces/activity';

    type ActivityItem = {
        id: number;
        event: string;
        message: string;
        actor_name: string;
        occurred_on: string;
        created_at: string;
    };

    let {
        targetWorkspace,
        activities,
        nextCursor,
    }: {
        targetWorkspace: { id: number; name: string };
        activities: ActivityItem[];
        nextCursor: string | null;
    } = $props();

    const grouped = $derived.by(() => {
        const map = new Map<string, ActivityItem[]>();
        for (const item of activities) {
            const list = map.get(item.occurred_on) ?? [];
            list.push(item);
            map.set(item.occurred_on, list);
        }

        return Array.from(map.entries());
    });

    function loadMore(): void {
        if (!nextCursor) {
            return;
        }

        router.get(
            activityIndex(targetWorkspace.id).url,
            { cursor: nextCursor },
            { preserveState: true, preserveScroll: true },
        );
    }
</script>

<AppHead title={`Aktivitas · ${targetWorkspace.name}`} />

<div class="flex flex-col gap-4">
    <div class="flex items-center justify-between">
        <Link href={dashboard()} class="text-xs font-bold text-teal underline">
            ← Beranda
        </Link>
        <span class="text-xs font-bold text-ink-soft uppercase">
            {targetWorkspace.name}
        </span>
    </div>

    {#if activities.length === 0}
        <WindowCard title="Aktivitas Workspace" tone="mustard">
            <p class="text-sm text-ink-soft">
                Belum ada aktivitas tercatat di workspace ini.
            </p>
        </WindowCard>
    {:else}
        {#each grouped as [date, items] (date)}
            <div class="flex flex-col gap-2">
                <h3 class="text-xs font-bold text-ink-soft uppercase">
                    {formatDayHeader(date)}
                </h3>
                <WindowCard title={formatDayHeader(date)} tone="ink">
                    <div class="flex flex-col gap-2">
                        {#each items as item (item.id)}
                            <div
                                class="border-b border-ink/15 pb-2 text-xs last:border-b-0 last:pb-0"
                            >
                                <p>{item.message}</p>
                            </div>
                        {/each}
                    </div>
                </WindowCard>
            </div>
        {/each}

        {#if nextCursor}
            <BevelButton variant="ghost" onclick={loadMore}>
                Muat Lebih Banyak
            </BevelButton>
        {/if}
    {/if}
</div>
