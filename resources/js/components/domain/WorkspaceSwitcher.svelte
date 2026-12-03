<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import PixelIcon from '@/components/retro/PixelIcon.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import { getCurrentWorkspace, getWorkspaces } from '@/lib/workspace';
    import {
        index as workspacesIndex,
        switchMethod as switchWorkspace,
    } from '@/routes/workspaces';
    import { index as activityIndex } from '@/routes/workspaces/activity';
    import { index as membersIndex } from '@/routes/workspaces/members';

    let open = $state(false);

    const current = $derived(getCurrentWorkspace());
    const workspaces = $derived(getWorkspaces());

    const roleLabel = (role: string): string => {
        switch (role) {
            case 'owner':
                return 'Pemilik';
            case 'admin':
                return 'Admin';
            case 'member':
                return 'Anggota';
            default:
                return 'Pengamat';
        }
    };

    function selectWorkspace(id: number): void {
        open = false;
        if (current?.id === id) {
            return;
        }
        router.post(switchWorkspace(id).url);
    }
</script>

{#if current}
    <button
        type="button"
        onclick={() => (open = true)}
        aria-label="Pindah workspace"
        class="flex min-h-8 max-w-[140px] items-center gap-1.5 rounded-sm border-2 border-ink bg-paper px-2 py-1 text-xs font-bold text-ink"
    >
        <span
            class="h-2.5 w-2.5 shrink-0 border border-ink"
            style="background-color: {current.color}"
        ></span>
        <span class="truncate">{current.name}</span>
        <span aria-hidden="true" class="text-[10px] text-ink-soft">▾</span>
    </button>

    {#if open}
        {#await import('@/components/retro/BottomSheet.svelte') then { default: BottomSheet }}
            <BottomSheet bind:open title="Pindah Workspace">
        <div class="flex flex-col gap-3">
            <div class="flex flex-col gap-2">
                {#each workspaces as ws (ws.id)}
                    <button
                        type="button"
                        onclick={() => selectWorkspace(ws.id)}
                        class="retro-shadow-sm flex min-h-12 w-full items-center justify-between gap-2 rounded-sm border-2 border-ink px-3 py-2 text-left {ws.id ===
                        current.id
                            ? 'bg-mustard text-ink'
                            : 'bg-paper text-ink'}"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <span
                                class="h-3.5 w-3.5 shrink-0 border-2 border-ink"
                                style="background-color: {ws.color}"
                            ></span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">
                                    {ws.name}
                                </p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <Stamp
                                label={roleLabel(ws.role)}
                                tone={ws.role === 'owner'
                                    ? 'olive'
                                    : ws.role === 'admin'
                                      ? 'plum'
                                      : 'mustard'}
                            />
                            {#if ws.id === current.id}
                                <PixelIcon name="check" size={16} />
                            {/if}
                        </div>
                    </button>
                {/each}
            </div>

            <div class="grid grid-cols-2 gap-2 border-t-2 border-ink/20 pt-3">
                <Link
                    href={membersIndex(current.id)}
                    onclick={() => (open = false)}
                    class="flex min-h-10 items-center justify-center gap-1.5 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                >
                    <PixelIcon name="users" size={16} />
                    <span>Anggota</span>
                </Link>
                <Link
                    href={activityIndex(current.id)}
                    onclick={() => (open = false)}
                    class="flex min-h-10 items-center justify-center gap-1.5 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                >
                    <PixelIcon name="activity" size={16} />
                    <span>Aktivitas</span>
                </Link>
                <Link
                    href={workspacesIndex()}
                    onclick={() => (open = false)}
                    class="retro-shadow-sm col-span-2 flex min-h-10 items-center justify-center gap-1.5 rounded-sm border-2 border-ink bg-teal px-3 text-xs font-bold text-primary-foreground"
                >
                    <PixelIcon name="plus" size={16} />
                    <span>Kelola &amp; Buat Workspace</span>
                </Link>
            </div>
        </div>
            </BottomSheet>
        {/await}
    {/if}
{/if}
