<script module lang="ts">
    import { index as accountsIndex } from '@/routes/accounts';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Akun & Dompet',
                href: accountsIndex(),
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
    import { formatMoney, parseMoneyInput } from '@/lib/format';
    import {
        archive as archiveAccount,
        destroy as destroyAccount,
        store as storeAccount,
        update as updateAccount,
    } from '@/routes/accounts';

    type AccountItem = {
        id: number;
        name: string;
        type: string;
        type_label: string;
        icon: string;
        color: string;
        initial_balance: number;
        balance: number;
        include_in_total: boolean;
        sort_order: number;
        archived_at: string | null;
    };

    type AccountTypeOption = {
        value: string;
        label: string;
    };

    let {
        accounts,
        accountTypes,
    }: {
        accounts: AccountItem[];
        accountTypes: AccountTypeOption[];
    } = $props();

    const activeAccounts = $derived(
        accounts.filter((a) => a.archived_at === null),
    );
    const archivedAccounts = $derived(
        accounts.filter((a) => a.archived_at !== null),
    );
    const totalBalance = $derived(
        activeAccounts
            .filter((a) => a.include_in_total)
            .reduce((sum, a) => sum + a.balance, 0),
    );

    let sheetOpen = $state(false);
    let editingAccount = $state<AccountItem | null>(null);
    let name = $state('');
    let type = $state('cash');
    let balanceInput = $state('0');
    let includeInTotal = $state(true);
    let submitting = $state(false);

    function openCreate(): void {
        editingAccount = null;
        name = '';
        type = 'cash';
        balanceInput = '0';
        includeInTotal = true;
        sheetOpen = true;
    }

    function openEdit(account: AccountItem): void {
        editingAccount = account;
        name = account.name;
        type = account.type;
        balanceInput = String(account.initial_balance);
        includeInTotal = account.include_in_total;
        sheetOpen = true;
    }

    function submitForm(event: SubmitEvent): void {
        event.preventDefault();
        const parsedBalance = parseMoneyInput(balanceInput) ?? 0;

        submitting = true;
        const payload = {
            name,
            type,
            initial_balance: parsedBalance,
            include_in_total: includeInTotal,
        };

        if (editingAccount) {
            router.put(updateAccount(editingAccount.id).url, payload, {
                onFinish: () => (submitting = false),
                onSuccess: () => (sheetOpen = false),
            });
        } else {
            router.post(storeAccount().url, payload, {
                onFinish: () => (submitting = false),
                onSuccess: () => (sheetOpen = false),
            });
        }
    }

    function toggleArchive(account: AccountItem): void {
        router.post(archiveAccount(account.id).url, {
            restore: account.archived_at !== null,
        });
    }

    function removeAccount(account: AccountItem): void {
        router.delete(destroyAccount(account.id).url);
    }
</script>

<AppHead title="Akun & Dompet" />

<div class="flex flex-col gap-4">
    <WindowCard title="Ringkasan Dompet" tone="teal">
        <div class="flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold text-ink-soft uppercase">
                    Total Saldo Aktif
                </p>
                <p class="money-nums font-pixel text-4xl leading-none">
                    {formatMoney(totalBalance)}
                </p>
            </div>
            <BevelButton variant="accent" onclick={openCreate}>
                + Akun
            </BevelButton>
        </div>
    </WindowCard>

    {#if activeAccounts.length === 0}
        <WindowCard title="Belum Ada Akun" tone="mustard">
            <p class="text-sm text-ink-soft">
                Buat akun pertamamu (mis. Dompet Tunai atau Rekening Bank) untuk
                mulai mencatat.
            </p>
            <BevelButton
                variant="primary"
                class="mt-3 w-full"
                onclick={openCreate}
            >
                Buat Akun Pertama
            </BevelButton>
        </WindowCard>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            {#each activeAccounts as account (account.id)}
                <div
                    class="retro-shadow flex items-center justify-between gap-3 rounded-sm border-2 border-ink bg-paper-2 p-3"
                >
                    <button
                        type="button"
                        onclick={() => openEdit(account)}
                        class="min-w-0 flex-1 text-left"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                class="border border-ink bg-paper px-1.5 py-0.5 text-[10px] font-bold uppercase"
                            >
                                {account.type_label}
                            </span>
                            {#if !account.include_in_total}
                                <span
                                    class="border border-ink bg-secondary px-1.5 py-0.5 text-[10px] font-bold text-ink-soft uppercase"
                                >
                                    Di luar total
                                </span>
                            {/if}
                        </div>
                        <p class="mt-1 truncate text-sm font-bold">
                            {account.name}
                        </p>
                        <p class="money-nums font-pixel text-2xl leading-tight">
                            {formatMoney(account.balance)}
                        </p>
                    </button>

                    <div class="flex shrink-0 flex-col gap-1.5">
                        <BevelButton
                            variant="ghost"
                            class="min-h-9 px-2.5 py-1 text-xs"
                            onclick={() => toggleArchive(account)}
                        >
                            Arsip
                        </BevelButton>
                    </div>
                </div>
            {/each}
        </div>
    {/if}

    {#if archivedAccounts.length > 0}
        <WindowCard title="Akun Diarsipkan" tone="ink">
            <div class="flex flex-col gap-2">
                {#each archivedAccounts as account (account.id)}
                    <div
                        class="flex items-center justify-between gap-2 border-b border-ink/20 pb-2 last:border-b-0 last:pb-0"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-ink-soft">
                                {account.name}
                            </p>
                            <p class="money-nums text-xs text-ink-soft">
                                {formatMoney(account.balance)}
                            </p>
                        </div>
                        <div class="flex gap-2">
                            <BevelButton
                                variant="ghost"
                                class="min-h-9 px-2.5 py-1 text-xs"
                                onclick={() => toggleArchive(account)}
                            >
                                Pulihkan
                            </BevelButton>
                            <BevelButton
                                variant="danger"
                                class="min-h-9 px-2.5 py-1 text-xs"
                                onclick={() => removeAccount(account)}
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
    title={editingAccount ? 'Ubah Akun' : 'Tambah Akun'}
>
    <form onsubmit={submitForm} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nama Akun
            <input
                type="text"
                bind:value={name}
                required
                maxlength={80}
                placeholder="mis. Dompet Tunai"
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Jenis
            <select
                bind:value={type}
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            >
                {#each accountTypes as option (option.value)}
                    <option value={option.value}>{option.label}</option>
                {/each}
            </select>
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Saldo Awal (Rp)
            <input
                type="text"
                inputmode="numeric"
                bind:value={balanceInput}
                class="money-nums min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex min-h-11 items-center gap-2 text-sm font-bold">
            <input
                type="checkbox"
                bind:checked={includeInTotal}
                class="h-5 w-5 border-2 border-ink accent-teal"
            />
            Masukkan dalam Total Saldo
        </label>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submitting}
            class="mt-2 w-full"
        >
            Simpan Akun
        </BevelButton>
    </form>
</BottomSheet>
