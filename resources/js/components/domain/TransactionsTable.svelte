<script module lang="ts">
    export type TransactionItem = {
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
        created_by_id?: number | null;
        created_by_name?: string | null;
        source_label?: string | null;
        is_ocr?: boolean;
        attachment?: {
            id: number;
            url: string;
            thumb_url: string;
        } | null;
    };
</script>

<script lang="ts">
    import { formatDate, formatMoney } from '@/lib/format';
    import { userChipTone, userInitials } from '@/lib/workspace';

    let {
        transactions,
        multiMember = false,
        sort = 'date',
        dir = 'desc',
        onsort,
        onselect,
    }: {
        transactions: TransactionItem[];
        multiMember?: boolean;
        sort?: 'date' | 'amount';
        dir?: 'asc' | 'desc';
        onsort: (field: 'date' | 'amount') => void;
        onselect: (item: TransactionItem) => void;
    } = $props();

    function sortIndicator(field: 'date' | 'amount'): string {
        if (sort !== field) {
            return '↕';
        }
        return dir === 'asc' ? '↑' : '↓';
    }

    function ariaSort(
        field: 'date' | 'amount',
    ): 'ascending' | 'descending' | 'none' {
        if (sort !== field) {
            return 'none';
        }
        return dir === 'asc' ? 'ascending' : 'descending';
    }

    function handleRowKeydown(
        event: KeyboardEvent,
        item: TransactionItem,
    ): void {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            onselect(item);
        }
    }
</script>

<div class="frame elevate-sm overflow-x-auto bg-paper-2 radius-theme">
    <table class="w-full border-collapse text-left text-xs">
        <caption class="sr-only">Daftar transaksi</caption>
        <thead class="sticky top-0 z-10 border-b-2 border-frame bg-paper-2">
            <tr>
                <th
                    scope="col"
                    aria-sort={ariaSort('date')}
                    class="px-3 py-2.5 font-bold uppercase"
                >
                    <button
                        type="button"
                        onclick={() => onsort('date')}
                        class="inline-flex cursor-pointer items-center gap-1 font-bold uppercase hover:underline"
                    >
                        <span>Tanggal</span>
                        <span aria-hidden="true">{sortIndicator('date')}</span>
                    </button>
                </th>
                <th scope="col" class="px-3 py-2.5 font-bold uppercase">
                    Kategori
                </th>
                <th scope="col" class="px-3 py-2.5 font-bold uppercase">
                    Catatan
                </th>
                <th scope="col" class="px-3 py-2.5 font-bold uppercase">
                    Akun
                </th>
                {#if multiMember}
                    <th scope="col" class="px-3 py-2.5 font-bold uppercase">
                        Dicatat oleh
                    </th>
                {/if}
                <th
                    scope="col"
                    aria-sort={ariaSort('amount')}
                    class="px-3 py-2.5 text-right font-bold uppercase"
                >
                    <button
                        type="button"
                        onclick={() => onsort('amount')}
                        class="inline-flex cursor-pointer items-center justify-end gap-1 font-bold uppercase hover:underline"
                    >
                        <span>Nominal</span>
                        <span aria-hidden="true">{sortIndicator('amount')}</span>
                    </button>
                </th>
            </tr>
        </thead>
        <tbody class="divide-y divide-frame/20">
            {#each transactions as item (item.id)}
                <tr
                    tabindex="0"
                    onclick={() => onselect(item)}
                    onkeydown={(e) => handleRowKeydown(e, item)}
                    class="cursor-pointer transition-colors hover:bg-paper focus-visible:bg-paper focus-visible:outline-none"
                >
                    <td class="whitespace-nowrap px-3 py-2.5 text-ink-soft">
                        {formatDate(item.occurred_on)}
                    </td>
                    <td class="px-3 py-2.5 font-bold">
                        {#if item.type === 'transfer'}
                            Transfer
                        {:else}
                            {item.category_name ?? item.type_label}
                        {/if}
                    </td>
                    <td class="max-w-[240px] truncate px-3 py-2.5 text-ink-soft">
                        {item.note ?? '—'}
                        {#if item.is_scheduled}
                            <span class="ml-1 font-bold text-ink">[Terjadwal]</span>
                        {/if}
                    </td>
                    <td class="whitespace-nowrap px-3 py-2.5">
                        {#if item.type === 'transfer'}
                            {item.account_name} → {item.to_account_name}
                        {:else}
                            {item.account_name}
                        {/if}
                    </td>
                    {#if multiMember}
                        <td class="whitespace-nowrap px-3 py-2.5">
                            <span class="inline-flex items-center gap-1.5">
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border border-ink text-[10px] font-bold {userChipTone(
                                        item.created_by_id,
                                    )}"
                                >
                                    {userInitials(item.created_by_name)}
                                </span>
                                <span class="truncate">
                                    {item.created_by_name ?? 'Mantan anggota'}
                                </span>
                            </span>
                        </td>
                    {/if}
                    <td
                        class="money-nums whitespace-nowrap px-3 py-2.5 text-right font-pixel text-xl leading-none {item.type ===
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
                    </td>
                </tr>
            {/each}
        </tbody>
    </table>
</div>
