<script module lang="ts">
    import { index as categoriesIndex } from '@/routes/categories';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Kategori',
                href: categoriesIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import {
        archive as archiveCategory,
        destroy as destroyCategory,
        store as storeCategory,
        update as updateCategory,
    } from '@/routes/categories';

    type CategoryItem = {
        id: number;
        name: string;
        type: 'income' | 'expense';
        type_label: string;
        icon: string;
        color: string;
        sort_order: number;
        archived_at: string | null;
    };

    let { categories }: { categories: CategoryItem[] } = $props();

    let activeTab = $state<'expense' | 'income'>('expense');
    let sheetOpen = $state(false);
    let editing = $state<CategoryItem | null>(null);
    let name = $state('');
    let type = $state<'expense' | 'income'>('expense');
    let color = $state('#2F7F79');
    let submitting = $state(false);

    const filtered = $derived(
        categories.filter((c) => c.type === activeTab),
    );
    const activeItems = $derived(
        filtered.filter((c) => c.archived_at === null),
    );
    const archivedItems = $derived(
        filtered.filter((c) => c.archived_at !== null),
    );

    function openCreate(): void {
        editing = null;
        name = '';
        type = activeTab;
        color = activeTab === 'expense' ? '#B8442F' : '#2F7F79';
        sheetOpen = true;
    }

    function openEdit(cat: CategoryItem): void {
        editing = cat;
        name = cat.name;
        type = cat.type;
        color = cat.color;
        sheetOpen = true;
    }

    function submitForm(event: SubmitEvent): void {
        event.preventDefault();
        submitting = true;

        if (editing) {
            router.put(
                updateCategory(editing.id).url,
                { name, color },
                {
                    onFinish: () => (submitting = false),
                    onSuccess: () => (sheetOpen = false),
                },
            );
        } else {
            router.post(
                storeCategory().url,
                { name, type, color },
                {
                    onFinish: () => (submitting = false),
                    onSuccess: () => (sheetOpen = false),
                },
            );
        }
    }
</script>

<AppHead title="Kategori" />

<div class="flex flex-col gap-4">
    <WindowCard title="Kelola Kategori" tone="teal">
        <div class="flex items-center justify-between gap-2">
            <div class="flex gap-2">
                <BevelButton
                    variant={activeTab === 'expense' ? 'danger' : 'ghost'}
                    class="min-h-10 px-3 text-xs"
                    onclick={() => (activeTab = 'expense')}
                >
                    Pengeluaran
                </BevelButton>
                <BevelButton
                    variant={activeTab === 'income' ? 'primary' : 'ghost'}
                    class="min-h-10 px-3 text-xs"
                    onclick={() => (activeTab = 'income')}
                >
                    Pemasukan
                </BevelButton>
            </div>
            <BevelButton
                variant="accent"
                class="min-h-10 px-3 text-xs"
                onclick={openCreate}
            >
                + Kategori
            </BevelButton>
        </div>
    </WindowCard>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        {#each activeItems as category (category.id)}
            <div
                class="retro-shadow-sm flex items-center justify-between gap-3 rounded-sm border-2 border-ink bg-paper-2 p-3"
            >
                <button
                    type="button"
                    onclick={() => openEdit(category)}
                    class="flex min-w-0 flex-1 items-center gap-2.5 text-left"
                >
                    <span
                        class="h-4 w-4 shrink-0 border-2 border-ink"
                        style:background-color={category.color}
                    ></span>
                    <span class="truncate text-sm font-bold">
                        {category.name}
                    </span>
                </button>
                <BevelButton
                    variant="ghost"
                    class="min-h-9 px-2.5 py-1 text-xs"
                    onclick={() =>
                        router.post(archiveCategory(category.id).url)}
                >
                    Arsip
                </BevelButton>
            </div>
        {/each}
    </div>

    {#if archivedItems.length > 0}
        <WindowCard title="Diarsipkan" tone="ink">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                {#each archivedItems as category (category.id)}
                    <div class="flex items-center justify-between gap-2">
                        <span class="truncate text-sm text-ink-soft">
                            {category.name}
                        </span>
                        <div class="flex gap-2">
                            <BevelButton
                                variant="ghost"
                                class="min-h-9 px-2.5 py-1 text-xs"
                                onclick={() =>
                                    router.post(
                                        archiveCategory(category.id).url,
                                        { restore: true },
                                    )}
                            >
                                Pulihkan
                            </BevelButton>
                            <BevelButton
                                variant="danger"
                                class="min-h-9 px-2.5 py-1 text-xs"
                                onclick={() =>
                                    router.delete(
                                        destroyCategory(category.id).url,
                                    )}
                            >
                                Hapus
                            </BevelButton>
                        </div>
                    </div>
                {/each}
            </div>
        </WindowCard>
    {/if}
</div>

<BottomSheet
    bind:open={sheetOpen}
    title={editing ? 'Ubah Kategori' : 'Tambah Kategori'}
>
    <form onsubmit={submitForm} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nama Kategori
            <input
                type="text"
                bind:value={name}
                required
                maxlength={80}
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Warna
            <input
                type="color"
                bind:value={color}
                class="h-11 w-20 rounded-sm border-2 border-ink bg-paper p-1"
            />
        </label>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submitting}
            class="mt-2 w-full"
        >
            Simpan Kategori
        </BevelButton>
    </form>
</BottomSheet>
