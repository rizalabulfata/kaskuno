<script module lang="ts">
    import { index as transactionsIndex } from '@/routes/transactions';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Transaksi',
                href: transactionsIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import { page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import TransactionForm from '@/components/domain/TransactionForm.svelte';
    import TransactionsTable, {
        type TransactionItem,
    } from '@/components/domain/TransactionsTable.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDayHeader, formatMoney } from '@/lib/format';
    import {
        can,
        isMultiMember,
        userChipTone,
        userInitials,
    } from '@/lib/workspace';
    import {
        destroy as destroyTransaction,
        index as indexTransactions,
    } from '@/routes/transactions';
    import { destroy as destroyAttachment } from '@/routes/attachments';

    let {
        transactions,
        nextCursor,
        filters,
        accounts = [],
        categories = [],
        members = [],
    }: {
        transactions: TransactionItem[];
        nextCursor: string | null;
        filters: {
            q: string;
            type: string;
            account_id?: number | null;
            category_id?: number | null;
            created_by?: number | null;
            from?: string;
            to?: string;
            sort?: 'date' | 'amount';
            dir?: 'asc' | 'desc';
        };
        accounts?: Array<{ id: number; name: string; balance: number }>;
        categories?: Array<{
            id: number;
            name: string;
            type: 'income' | 'expense';
            color: string;
        }>;
        members?: Array<{ id: number; name: string }>;
    } = $props();

    const authUserId = $derived(
        (page.props as { auth?: { user?: { id: number } } })?.auth?.user?.id,
    );
    const multiMember = $derived(isMultiMember());

    let search = $state('');
    let typeFilter = $state('');
    let accountFilter = $state<string>('');
    let categoryFilter = $state<string>('');
    let createdByFilter = $state<string>('');
    let fromFilter = $state('');
    let toFilter = $state('');
    let sortField = $state<'date' | 'amount'>('date');
    let sortDir = $state<'asc' | 'desc'>('desc');
    let selected = $state<TransactionItem | null>(null);
    let detailOpen = $state(false);
    let editing = $state<TransactionItem | null>(null);
    let editOpen = $state(false);
    let duplicating = $state<TransactionItem | null>(null);
    let duplicateOpen = $state(false);

    const todayIso = new Date().toISOString().slice(0, 10);

    $effect(() => {
        search = filters.q;
        typeFilter = filters.type;
        accountFilter = filters.account_id ? String(filters.account_id) : '';
        categoryFilter = filters.category_id ? String(filters.category_id) : '';
        createdByFilter = filters.created_by ? String(filters.created_by) : '';
        fromFilter = filters.from ?? '';
        toFilter = filters.to ?? '';
        sortField = filters.sort === 'amount' ? 'amount' : 'date';
        sortDir = filters.dir === 'asc' ? 'asc' : 'desc';
    });

    const canEditSelected = $derived.by(() => {
        if (!selected) {
            return false;
        }
        if (can('edit_others_transaction')) {
            return true;
        }

        return (
            can('edit_own_transaction') && selected.created_by_id === authUserId
        );
    });
    const canDuplicateSelected = $derived(can('create_transaction'));

    const grouped = $derived.by(() => {
        const map = new Map<string, TransactionItem[]>();
        for (const item of transactions) {
            const list = map.get(item.occurred_on) ?? [];
            list.push(item);
            map.set(item.occurred_on, list);
        }

        return Array.from(map.entries());
    });

    function buildFilterParams(cursor?: string): Record<string, string | undefined> {
        return {
            q: search || undefined,
            type: typeFilter || undefined,
            account_id: accountFilter || undefined,
            category_id: categoryFilter || undefined,
            created_by: createdByFilter || undefined,
            from: fromFilter || undefined,
            to: toFilter || undefined,
            sort: sortField,
            dir: sortDir,
            cursor,
        };
    }

    let searchTimer: ReturnType<typeof setTimeout> | undefined;

    function applyFilter(): void {
        clearTimeout(searchTimer);
        router.cancelAll();
        router.get(indexTransactions().url, buildFilterParams(), {
            only: ['transactions', 'nextCursor', 'filters'],
            preserveState: true,
            preserveScroll: true,
        });
    }

    function scheduleSearch(): void {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            applyFilter();
        }, 280);
    }

    function handleSort(field: 'date' | 'amount'): void {
        if (sortField === field) {
            sortDir = sortDir === 'desc' ? 'asc' : 'desc';
        } else {
            sortField = field;
            sortDir = 'desc';
        }
        applyFilter();
    }

    function loadMore(): void {
        if (!nextCursor) {
            return;
        }
        router.get(indexTransactions().url, buildFilterParams(nextCursor), {
            only: ['transactions', 'nextCursor', 'filters'],
            preserveState: true,
            preserveScroll: true,
        });
    }

    function openDetail(item: TransactionItem): void {
        selected = item;
        detailOpen = true;
    }

    function startEdit(): void {
        if (!selected) {
            return;
        }
        editing = selected;
        detailOpen = false;
        editOpen = true;
    }

    function startDuplicate(): void {
        if (!selected) {
            return;
        }
        duplicating = selected;
        detailOpen = false;
        duplicateOpen = true;
    }

    function removeSelected(): void {
        if (!selected) {
            return;
        }
        const id = selected.id;
        detailOpen = false;
        router.delete(destroyTransaction(id).url, { preserveScroll: true });
    }
</script>

<AppHead title="Transaksi" />

<div class="flex flex-col gap-4">
    <WindowCard title="Filter Transaksi" tone="teal">
        <div class="flex flex-col gap-2">
            <div class="flex gap-2">
                <input
                    type="search"
                    bind:value={search}
                    oninput={scheduleSearch}
                    onkeydown={(e) => {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            applyFilter();
                        }
                    }}
                    placeholder="Cari catatan..."
                    class="min-h-10 flex-1 rounded-sm border-2 border-ink bg-paper px-3 text-sm"
                />
                <BevelButton
                    variant="accent"
                    class="min-h-10 px-3 text-xs"
                    onclick={applyFilter}
                >
                    Cari
                </BevelButton>
            </div>
            <div class="flex flex-wrap gap-1.5">
                {#each [['', 'Semua'], ['expense', 'Keluar'], ['income', 'Masuk'], ['transfer', 'Transfer']] as [val, label] (val)}
                    <button
                        type="button"
                        onclick={() => {
                            typeFilter = val;
                            applyFilter();
                        }}
                        class="border-2 border-ink px-2.5 py-1 text-xs font-bold {typeFilter ===
                        val
                            ? 'bg-mustard text-ink'
                            : 'bg-paper text-ink'}"
                    >
                        {label}
                    </button>
                {/each}
            </div>
            <div class="grid grid-cols-2 gap-2 lg:grid-cols-4">
                <select
                    bind:value={accountFilter}
                    onchange={applyFilter}
                    aria-label="Filter akun"
                    class="min-h-9 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                >
                    <option value="">Semua Akun</option>
                    {#each accounts as account (account.id)}
                        <option value={String(account.id)}>{account.name}</option>
                    {/each}
                </select>
                <select
                    bind:value={categoryFilter}
                    onchange={applyFilter}
                    aria-label="Filter kategori"
                    class="min-h-9 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                >
                    <option value="">Semua Kategori</option>
                    {#each categories as category (category.id)}
                        <option value={String(category.id)}>{category.name}</option>
                    {/each}
                </select>
                <input
                    type="date"
                    bind:value={fromFilter}
                    onchange={applyFilter}
                    aria-label="Dari tanggal"
                    class="min-h-9 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                />
                <input
                    type="date"
                    bind:value={toFilter}
                    onchange={applyFilter}
                    aria-label="Sampai tanggal"
                    class="min-h-9 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                />
            </div>
            {#if multiMember && members.length > 1}
                <select
                    bind:value={createdByFilter}
                    onchange={applyFilter}
                    aria-label="Filter anggota pencatat"
                    class="min-h-9 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                >
                    <option value="">Semua Anggota</option>
                    {#each members as member (member.id)}
                        <option value={String(member.id)}>{member.name}</option>
                    {/each}
                </select>
            {/if}
        </div>
    </WindowCard>

    {#if transactions.length === 0}
        <WindowCard title="Kosong" tone="mustard">
            <p class="text-sm text-ink-soft">
                Belum ada transaksi yang sesuai. Ketuk tombol [+] di bawah untuk
                mulai mencatat!
            </p>
        </WindowCard>
    {:else}
        <div class="hidden lg:block">
            <TransactionsTable
                {transactions}
                {multiMember}
                sort={sortField}
                dir={sortDir}
                onsort={handleSort}
                onselect={openDetail}
            />
        </div>

        <div class="flex flex-col gap-4 lg:hidden">
            {#each grouped as [date, items] (date)}
            <div class="flex flex-col gap-2">
                <h3 class="text-xs font-bold text-ink-soft uppercase">
                    {formatDayHeader(date)}
                </h3>
                {#each items as item (item.id)}
                    <button
                        type="button"
                        onclick={() => openDetail(item)}
                        class="retro-shadow-sm flex items-center justify-between gap-3 rounded-sm border-2 border-ink bg-paper-2 p-3 text-left"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            {#if multiMember}
                                <span
                                    title={item.created_by_name ?? 'Mantan anggota'}
                                    class="flex h-7 w-7 shrink-0 items-center justify-center rounded-sm border border-ink text-[10px] font-bold {userChipTone(
                                        item.created_by_id,
                                    )}"
                                >
                                    {userInitials(item.created_by_name)}
                                </span>
                            {/if}
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">
                                    {#if item.type === 'transfer'}
                                        {item.account_name} → {item.to_account_name}
                                    {:else}
                                        {item.category_name ?? item.type_label}
                                    {/if}
                                </p>
                                <p class="truncate text-xs text-ink-soft">
                                    {item.account_name}
                                    {#if item.note}
                                        · {item.note}
                                    {/if}
                                    {#if item.is_scheduled}
                                        · [Terjadwal]
                                    {/if}
                                </p>
                            </div>
                        </div>

                        <p
                            class="money-nums shrink-0 font-pixel text-2xl leading-none {item.type ===
                            'income'
                                ? 'text-teal'
                                : item.type === 'expense'
                                  ? 'text-brick'
                                  : 'text-ink'}"
                        >
                            {item.type === 'income'
                                ? '+'
                                : item.type === 'expense'
                                  ? '-'
                                  : ''}{formatMoney(item.amount)}
                        </p>
                    </button>
                {/each}
            </div>
        {/each}
        </div>

        {#if nextCursor}
            <BevelButton variant="ghost" onclick={loadMore}>
                Muat Lebih Banyak
            </BevelButton>
        {/if}
    {/if}
</div>

<BottomSheet bind:open={detailOpen} title="Detail Transaksi">
    {#if selected}
        <div class="flex flex-col gap-3">
            <p class="money-nums font-pixel text-4xl leading-none">
                {formatMoney(selected.amount)}
            </p>
            <div class="space-y-1 text-sm">
                <p><strong>Tipe:</strong> {selected.type_label}</p>
                <p><strong>Tanggal:</strong> {formatDayHeader(selected.occurred_on)}</p>
                <p><strong>Akun:</strong> {selected.account_name}</p>
                {#if selected.category_name}
                    <p><strong>Kategori:</strong> {selected.category_name}</p>
                {/if}
                {#if selected.note}
                    <p><strong>Catatan:</strong> {selected.note}</p>
                {/if}
                {#if multiMember}
                    <p>
                        <strong>Dicatat oleh:</strong>
                        {selected.created_by_name ?? 'Mantan anggota'}
                    </p>
                {/if}
                {#if selected.source_label}
                    <p>
                        <strong>Sumber:</strong>
                        <span class="border border-frame bg-paper px-1.5 py-0.5 text-xs font-bold">
                            {selected.source_label}
                        </span>
                        {#if selected.is_ocr}
                            <span class="ml-1 border border-frame bg-mustard px-1.5 py-0.5 text-xs font-bold">
                                OCR
                            </span>
                        {/if}
                    </p>
                {/if}
            </div>
            {#if selected.attachment}
                <div class="flex flex-col gap-2 border-2 border-frame bg-paper p-2">
                    <a
                        href={selected.attachment.url}
                        target="_blank"
                        rel="noreferrer"
                    >
                        <img
                            src={selected.attachment.thumb_url}
                            alt="Foto struk transaksi"
                            class="max-h-48 w-full object-contain"
                        />
                    </a>
                    {#if canEditSelected}
                        <BevelButton
                            variant="ghost"
                            class="min-h-8 text-xs"
                            onclick={() => {
                                if (!selected?.attachment) {
                                    return;
                                }
                                const id = selected.attachment.id;
                                detailOpen = false;
                                router.delete(destroyAttachment(id).url, {
                                    preserveScroll: true,
                                });
                            }}
                        >
                            Hapus Foto
                        </BevelButton>
                    {/if}
                </div>
            {/if}
            {#if canEditSelected || canDuplicateSelected}
                <div class="mt-2 grid grid-cols-2 gap-2">
                    {#if canEditSelected}
                        <BevelButton
                            variant="accent"
                            class="w-full"
                            onclick={startEdit}
                        >
                            Ubah
                        </BevelButton>
                    {/if}
                    {#if canDuplicateSelected}
                        <BevelButton
                            variant="ghost"
                            class="w-full"
                            onclick={startDuplicate}
                        >
                            Duplikat
                        </BevelButton>
                    {/if}
                </div>
            {/if}
            {#if canEditSelected}
                <BevelButton
                    variant="danger"
                    class="w-full"
                    onclick={removeSelected}
                >
                    Hapus Transaksi
                </BevelButton>
            {/if}
        </div>
    {/if}
</BottomSheet>

<BottomSheet bind:open={editOpen} title="Ubah Transaksi">
    {#if editOpen && editing}
        <TransactionForm
            mode="edit"
            transactionId={editing.id}
            lockType={editing.debt_id !== null}
            initialValues={{
                type: editing.type,
                amount: editing.amount,
                account_id: editing.account_id,
                to_account_id: editing.to_account_id,
                category_id: editing.category_id,
                occurred_on: editing.occurred_on,
                note: editing.note,
            }}
            onsuccess={() => {
                editOpen = false;
                editing = null;
            }}
        />
    {/if}
</BottomSheet>

<BottomSheet bind:open={duplicateOpen} title="Duplikat Transaksi">
    {#if duplicateOpen && duplicating}
        <TransactionForm
            mode="create"
            initialValues={{
                type: duplicating.type,
                amount: duplicating.amount,
                account_id: duplicating.account_id,
                to_account_id: duplicating.to_account_id,
                category_id: duplicating.category_id,
                occurred_on: todayIso,
                note: duplicating.note,
            }}
            onsuccess={() => {
                duplicateOpen = false;
                duplicating = null;
            }}
        />
    {/if}
</BottomSheet>
