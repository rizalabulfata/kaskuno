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
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDayHeader, formatMoney } from '@/lib/format';
    import {
        destroy as destroyTransaction,
        index as indexTransactions,
    } from '@/routes/transactions';

    type TransactionItem = {
        id: number;
        type: 'income' | 'expense' | 'transfer';
        type_label: string;
        amount: number;
        occurred_on: string;
        note: string | null;
        is_scheduled: boolean;
        debt_id: number | null;
        account_id: number;
        account_name: string;
        to_account_id: number | null;
        to_account_name: string | null;
        category_id: number | null;
        category_name: string | null;
        category_color: string | null;
    };

    let {
        transactions,
        nextCursor,
        filters,
    }: {
        transactions: TransactionItem[];
        nextCursor: string | null;
        filters: {
            q: string;
            type: string;
        };
    } = $props();

    let search = $state('');
    let typeFilter = $state('');
    let selected = $state<TransactionItem | null>(null);
    let detailOpen = $state(false);

    $effect(() => {
        search = filters.q;
        typeFilter = filters.type;
    });

    const grouped = $derived.by(() => {
        const map = new Map<string, TransactionItem[]>();
        for (const item of transactions) {
            const list = map.get(item.occurred_on) ?? [];
            list.push(item);
            map.set(item.occurred_on, list);
        }

        return Array.from(map.entries());
    });

    function applyFilter(): void {
        router.get(
            indexTransactions().url,
            {
                q: search || undefined,
                type: typeFilter || undefined,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    function loadMore(): void {
        if (!nextCursor) {
            return;
        }
        router.get(
            indexTransactions().url,
            {
                q: search || undefined,
                type: typeFilter || undefined,
                cursor: nextCursor,
            },
            { preserveState: true, preserveScroll: true },
        );
    }

    function openDetail(item: TransactionItem): void {
        selected = item;
        detailOpen = true;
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
            </div>
            <BevelButton
                variant="danger"
                class="mt-2 w-full"
                onclick={removeSelected}
            >
                Hapus Transaksi
            </BevelButton>
        </div>
    {/if}
</BottomSheet>
