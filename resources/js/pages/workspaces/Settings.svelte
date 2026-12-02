<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { can } from '@/lib/workspace';
    import {
        archive as archiveWorkspace,
        destroy as destroyWorkspace,
        index as workspacesIndex,
        update as updateWorkspace,
    } from '@/routes/workspaces';

    type TargetWorkspace = {
        id: number;
        name: string;
        type: string;
        type_label: string;
        icon: string;
        color: string;
        timezone: string;
        period_start_day: number;
        starts_on: string | null;
        ends_on: string | null;
        is_personal: boolean;
        archived_at: string | null;
    };

    let {
        targetWorkspace,
        timezones,
    }: {
        targetWorkspace: TargetWorkspace;
        timezones: string[];
    } = $props();

    const canManage = $derived(can('manage_settings'));
    const canDelete = $derived(
        can('manage_ownership') && !targetWorkspace.is_personal,
    );

    let name = $state(untrack(() => targetWorkspace.name));
    let color = $state(untrack(() => targetWorkspace.color));
    let timezone = $state(untrack(() => targetWorkspace.timezone));
    let periodStartDay = $state(untrack(() => targetWorkspace.period_start_day));
    let startsOn = $state(untrack(() => targetWorkspace.starts_on ?? ''));
    let endsOn = $state(untrack(() => targetWorkspace.ends_on ?? ''));
    let confirmName = $state('');

    $effect(() => {
        name = targetWorkspace.name;
        color = targetWorkspace.color;
        timezone = targetWorkspace.timezone;
        periodStartDay = targetWorkspace.period_start_day;
        startsOn = targetWorkspace.starts_on ?? '';
        endsOn = targetWorkspace.ends_on ?? '';
    });
    let saving = $state(false);
    let deleting = $state(false);
    let errors = $state<Record<string, string>>({});

    function saveSettings(event: SubmitEvent): void {
        event.preventDefault();
        if (!canManage) {
            return;
        }

        saving = true;
        errors = {};

        router.put(
            updateWorkspace(targetWorkspace.id).url,
            {
                name: name.trim(),
                color,
                timezone,
                period_start_day: Number(periodStartDay),
                starts_on:
                    targetWorkspace.type === 'event' && startsOn
                        ? startsOn
                        : null,
                ends_on:
                    targetWorkspace.type === 'event' && endsOn ? endsOn : null,
            },
            {
                preserveScroll: true,
                onError: (err: Record<string, string>) => {
                    errors = err;
                },
                onFinish: () => {
                    saving = false;
                },
            },
        );
    }

    function toggleArchive(): void {
        router.post(
            archiveWorkspace(targetWorkspace.id).url,
            {
                restore: targetWorkspace.archived_at !== null,
            },
            { preserveScroll: true },
        );
    }

    function submitDelete(event: SubmitEvent): void {
        event.preventDefault();
        deleting = true;
        errors = {};

        router.delete(destroyWorkspace(targetWorkspace.id).url, {
            data: { confirm_name: confirmName },
            onError: (err: Record<string, string>) => {
                errors = err;
            },
            onFinish: () => {
                deleting = false;
            },
        });
    }
</script>

<AppHead title={`Pengaturan · ${targetWorkspace.name}`} />

<div class="flex flex-col gap-4">
    <div>
        <Link
            href={workspacesIndex()}
            class="text-xs font-bold text-teal underline"
        >
            ← Kembali ke Daftar Workspace
        </Link>
    </div>

    <WindowCard title="Pengaturan Workspace" tone="teal">
        <form onsubmit={saveSettings} class="flex flex-col gap-3">
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Nama Workspace
                <input
                    type="text"
                    bind:value={name}
                    disabled={!canManage}
                    maxlength={80}
                    class="min-h-10 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal disabled:opacity-60"
                />
                {#if errors.name}
                    <span class="text-xs text-brick normal-case">
                        {errors.name}
                    </span>
                {/if}
            </label>

            <div class="grid grid-cols-2 gap-2">
                <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                    Warna
                    <input
                        type="color"
                        bind:value={color}
                        disabled={!canManage}
                        class="h-10 w-full rounded-sm border-2 border-ink bg-paper p-1"
                    />
                </label>

                <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                    Tanggal Mulai Periode
                    <input
                        type="number"
                        min={1}
                        max={28}
                        bind:value={periodStartDay}
                        disabled={!canManage}
                        class="min-h-10 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal disabled:opacity-60"
                    />
                </label>
            </div>

            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Zona Waktu
                <select
                    bind:value={timezone}
                    disabled={!canManage}
                    class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal disabled:opacity-60"
                >
                    {#each timezones as tz (tz)}
                        <option value={tz}>{tz}</option>
                    {/each}
                </select>
            </label>

            {#if targetWorkspace.type === 'event'}
                <div class="grid grid-cols-2 gap-2">
                    <label
                        class="flex flex-col gap-1 text-xs font-bold uppercase"
                    >
                        Tanggal Mulai
                        <input
                            type="date"
                            bind:value={startsOn}
                            disabled={!canManage}
                            class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                        />
                    </label>
                    <label
                        class="flex flex-col gap-1 text-xs font-bold uppercase"
                    >
                        Tanggal Selesai
                        <input
                            type="date"
                            bind:value={endsOn}
                            disabled={!canManage}
                            class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                        />
                    </label>
                </div>
            {/if}

            {#if canManage}
                <BevelButton
                    type="submit"
                    variant="primary"
                    loading={saving}
                    class="w-full"
                >
                    Simpan Pengaturan
                </BevelButton>
            {:else}
                <p class="text-xs text-ink-soft">
                    Hanya pemilik atau admin yang dapat mengubah pengaturan
                    workspace.
                </p>
            {/if}
        </form>
    </WindowCard>

    {#if canDelete}
        <WindowCard title="Zona Berbahaya" tone="brick">
            <div class="flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs">
                        {targetWorkspace.archived_at
                            ? 'Workspace sedang diarsipkan.'
                            : 'Arsipkan workspace agar tidak muncul di daftar aktif.'}
                    </p>
                    <BevelButton
                        variant="ghost"
                        class="shrink-0 text-xs"
                        onclick={toggleArchive}
                    >
                        {targetWorkspace.archived_at
                            ? 'Aktifkan Kembali'
                            : 'Arsipkan'}
                    </BevelButton>
                </div>

                <form
                    onsubmit={submitDelete}
                    class="flex flex-col gap-2 border-t-2 border-ink/20 pt-3"
                >
                    <p class="text-xs font-bold text-brick">
                        Ketik "{targetWorkspace.name}" untuk menghapus workspace
                        ini secara permanen beserta seluruh datanya.
                    </p>
                    <input
                        type="text"
                        bind:value={confirmName}
                        placeholder={targetWorkspace.name}
                        class="min-h-10 rounded-sm border-2 border-ink bg-paper px-3 text-sm"
                    />
                    {#if errors.confirm_name}
                        <span class="text-xs font-bold text-brick">
                            {errors.confirm_name}
                        </span>
                    {/if}
                    <BevelButton
                        type="submit"
                        variant="danger"
                        loading={deleting}
                        disabled={confirmName.trim() !== targetWorkspace.name}
                        class="w-full"
                    >
                        Hapus Workspace Permanen
                    </BevelButton>
                </form>
            </div>
        </WindowCard>
    {/if}
</div>
