<script lang="ts">
    import { Link, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import {
        settings as workspaceSettings,
        store as storeWorkspace,
        switchMethod as switchWorkspace,
    } from '@/routes/workspaces';
    import { index as activityIndex } from '@/routes/workspaces/activity';
    import { index as membersIndex } from '@/routes/workspaces/members';

    type WorkspaceCard = {
        id: number;
        name: string;
        type: string;
        type_label: string;
        icon: string;
        color: string;
        role: string;
        role_label: string;
        members_count: number;
        is_personal: boolean;
        is_current: boolean;
        archived_at: string | null;
    };

    let {
        workspaceList,
        workspaceTypes,
    }: {
        workspaceList: WorkspaceCard[];
        workspaceTypes: Array<{ value: string; label: string }>;
        timezones: string[];
    } = $props();

    let createOpen = $state(false);
    let name = $state('');
    let type = $state('family');
    let color = $state('#2F7F79');
    let startsOn = $state('');
    let endsOn = $state('');
    let createDefaultAccount = $state(true);
    let submitting = $state(false);
    let errors = $state<Record<string, string>>({});

    const templatePreviews: Record<string, string[]> = {
        family: [
            'Belanja Dapur',
            'Listrik/Air/Internet',
            'Sekolah',
            'Kesehatan',
            'Transport',
            'Hiburan',
            'Uang Saku',
        ],
        group: [
            'Sewa Lapangan',
            'Shuttlecock',
            'Konsumsi',
            'Iuran Anggota',
            'Turnamen',
        ],
        event: ['Venue', 'Katering', 'Dekorasi', 'Dokumentasi', 'Sponsor', 'Tiket'],
        other: ['Operasional', 'Konsumsi', 'Pemasukan'],
    };

    function openCreate(): void {
        name = '';
        type = workspaceTypes[0]?.value ?? 'family';
        color = '#2F7F79';
        startsOn = '';
        endsOn = '';
        createDefaultAccount = true;
        errors = {};
        createOpen = true;
    }

    function submitCreate(event: SubmitEvent): void {
        event.preventDefault();
        if (!name.trim()) {
            return;
        }

        submitting = true;
        errors = {};

        router.post(
            storeWorkspace().url,
            {
                name: name.trim(),
                type,
                color,
                starts_on: type === 'event' && startsOn ? startsOn : null,
                ends_on: type === 'event' && endsOn ? endsOn : null,
                create_default_account: createDefaultAccount,
            },
            {
                preserveScroll: true,
                onError: (err: Record<string, string>) => {
                    errors = err;
                },
                onFinish: () => {
                    submitting = false;
                },
                onSuccess: () => {
                    createOpen = false;
                },
            },
        );
    }
</script>

<AppHead title="Workspace" />

<div class="flex flex-col gap-4">
    <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-bold text-ink-soft uppercase">
            Daftar Workspace ({workspaceList.length})
        </p>
        <BevelButton variant="primary" onclick={openCreate}>
            + Buat Workspace
        </BevelButton>
    </div>

    {#each workspaceList as ws (ws.id)}
        <WindowCard
            title={ws.name}
            tone={ws.is_current ? 'teal' : 'mustard'}
        >
            {#snippet headerRight()}
                <Stamp
                    label={ws.role_label}
                    tone={ws.role === 'owner'
                        ? 'olive'
                        : ws.role === 'admin'
                          ? 'plum'
                          : 'mustard'}
                />
            {/snippet}

            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2">
                        <span
                            class="h-3.5 w-3.5 border border-ink"
                            style="background-color: {ws.color}"
                        ></span>
                        <span class="font-bold">{ws.type_label}</span>
                        <span class="text-ink-soft">
                            · {ws.members_count} anggota
                        </span>
                    </div>
                    {#if ws.is_current}
                        <span class="font-bold text-teal uppercase">Aktif</span>
                    {:else if ws.archived_at}
                        <span class="font-bold text-brick uppercase">
                            Diarsipkan
                        </span>
                    {/if}
                </div>

                <div class="flex flex-wrap gap-2">
                    {#if !ws.is_current && !ws.archived_at}
                        <BevelButton
                            variant="accent"
                            class="px-3 text-xs"
                            onclick={() => router.post(switchWorkspace(ws.id).url)}
                        >
                            Pakai
                        </BevelButton>
                    {/if}
                    <Link
                        href={membersIndex(ws.id)}
                        class="flex min-h-9 items-center rounded-sm border-2 border-ink bg-paper px-3 text-xs font-bold"
                    >
                        Anggota
                    </Link>
                    <Link
                        href={activityIndex(ws.id)}
                        class="flex min-h-9 items-center rounded-sm border-2 border-ink bg-paper px-3 text-xs font-bold"
                    >
                        Aktivitas
                    </Link>
                    <Link
                        href={workspaceSettings(ws.id)}
                        class="flex min-h-9 items-center rounded-sm border-2 border-ink bg-paper px-3 text-xs font-bold"
                    >
                        Pengaturan
                    </Link>
                </div>
            </div>
        </WindowCard>
    {/each}
</div>

<BottomSheet bind:open={createOpen} title="Buat Workspace Baru">
    <form onsubmit={submitCreate} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nama Workspace
            <input
                type="text"
                bind:value={name}
                maxlength={80}
                required
                placeholder="Mis. Keluarga, Badminton Jumat"
                class="min-h-10 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
            {#if errors.name}
                <span class="text-xs text-brick normal-case">{errors.name}</span>
            {/if}
        </label>

        <div>
            <p class="mb-1 text-xs font-bold uppercase">Tipe &amp; Template</p>
            <div class="grid grid-cols-2 gap-2">
                {#each workspaceTypes as item (item.value)}
                    <button
                        type="button"
                        onclick={() => (type = item.value)}
                        class="min-h-10 rounded-sm border-2 border-ink px-3 py-2 text-left text-xs font-bold {type ===
                        item.value
                            ? 'bg-mustard text-ink'
                            : 'bg-paper text-ink'}"
                    >
                        {item.label}
                    </button>
                {/each}
            </div>
            {#if templatePreviews[type]}
                <p class="mt-1.5 text-[11px] text-ink-soft">
                    Kategori bawaan: {templatePreviews[type].join(', ')}
                </p>
            {/if}
        </div>

        {#if type === 'event'}
            <div class="grid grid-cols-2 gap-2">
                <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                    Mulai
                    <input
                        type="date"
                        bind:value={startsOn}
                        class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                    />
                </label>
                <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                    Selesai
                    <input
                        type="date"
                        bind:value={endsOn}
                        class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
                    />
                </label>
            </div>
        {/if}

        <label class="flex items-center gap-2 text-xs font-bold">
            <input
                type="checkbox"
                bind:checked={createDefaultAccount}
                class="h-4 w-4 border-2 border-ink"
            />
            <span>Buat akun kas default otomatis</span>
        </label>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submitting}
            class="w-full"
        >
            Simpan Workspace
        </BevelButton>
    </form>
</BottomSheet>
