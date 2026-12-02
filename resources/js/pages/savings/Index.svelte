<script module lang="ts">
    import { index as savingsIndex } from '@/routes/savings';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Tabungan',
                href: savingsIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import ChunkyProgress from '@/components/retro/ChunkyProgress.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney, parseMoneyInput } from '@/lib/format';
    import { store as storeSaving } from '@/routes/savings';
    import { store as storeEntry } from '@/routes/savings/entries';

    type GoalItem = {
        id: number;
        name: string;
        target_amount: number;
        current_amount: number;
        target_date: string | null;
        status: 'active' | 'done' | 'archived';
        percentage: number;
        monthly_suggestion: number | null;
    };

    let {
        goals,
        accounts,
    }: {
        goals: GoalItem[];
        accounts: Array<{ id: number; name: string; balance: number }>;
    } = $props();

    const todayIso = new Date().toISOString().slice(0, 10);

    let createOpen = $state(false);
    let name = $state('');
    let targetInput = $state('1000000');
    let targetDate = $state('');
    let submittingGoal = $state(false);

    let entryOpen = $state(false);
    let selectedGoal = $state<GoalItem | null>(null);
    let entryType = $state<'deposit' | 'withdraw'>('deposit');
    let entryAmountInput = $state('100000');
    let entryAccountId = $state<string>('');
    let submittingEntry = $state(false);

    function submitGoal(event: SubmitEvent): void {
        event.preventDefault();
        const target = parseMoneyInput(targetInput);
        if (!target || target <= 0) {
            return;
        }

        submittingGoal = true;
        router.post(
            storeSaving().url,
            {
                name,
                target_amount: target,
                target_date: targetDate || null,
            },
            {
                onFinish: () => (submittingGoal = false),
                onSuccess: () => {
                    createOpen = false;
                    name = '';
                },
            },
        );
    }

    function openEntry(goal: GoalItem, type: 'deposit' | 'withdraw'): void {
        selectedGoal = goal;
        entryType = type;
        entryAmountInput = '100000';
        entryAccountId = '';
        entryOpen = true;
    }

    function submitEntry(event: SubmitEvent): void {
        event.preventDefault();
        if (!selectedGoal) {
            return;
        }
        const amount = parseMoneyInput(entryAmountInput);
        if (!amount || amount <= 0) {
            return;
        }

        submittingEntry = true;
        router.post(
            storeEntry(selectedGoal.id).url,
            {
                type: entryType,
                amount,
                occurred_on: todayIso,
                account_id:
                    entryAccountId === '' ? null : Number(entryAccountId),
            },
            {
                onFinish: () => (submittingEntry = false),
                onSuccess: () => (entryOpen = false),
            },
        );
    }
</script>

<AppHead title="Tabungan" />

<div class="flex flex-col gap-4">
    <WindowCard title="Target Tabungan" tone="olive">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs text-ink-soft">
                Sisihkan dana untuk tujuan impianmu.
            </p>
            <BevelButton variant="accent" onclick={() => (createOpen = true)}>
                + Target
            </BevelButton>
        </div>
    </WindowCard>

    {#if goals.length === 0}
        <WindowCard title="Belum Ada Target" tone="mustard">
            <p class="text-sm text-ink-soft">
                Buat target tabungan pertamamu (mis. Dana Darurat atau Laptop).
            </p>
        </WindowCard>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        {#each goals as goal (goal.id)}
            <WindowCard
                title={goal.name}
                tone={goal.status === 'done' ? 'olive' : 'teal'}
            >
                <div class="flex flex-col gap-2">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="money-nums text-sm font-bold">
                            {formatMoney(goal.current_amount)} / {formatMoney(
                                goal.target_amount,
                            )}
                        </span>
                        {#if goal.status === 'done'}
                            <Stamp label="TERCAPAI!" tone="olive" />
                        {:else}
                            <span class="font-pixel text-xl">
                                {goal.percentage}%
                            </span>
                        {/if}
                    </div>

                    <ChunkyProgress percentage={goal.percentage} status="safe" />

                    {#if goal.target_date}
                        <p class="text-xs text-ink-soft">
                            Target: {formatDate(goal.target_date)}
                            {#if goal.monthly_suggestion}
                                · Saran {formatMoney(
                                    goal.monthly_suggestion,
                                )}/bln
                            {/if}
                        </p>
                    {/if}

                    <div class="mt-1 flex gap-2">
                        <BevelButton
                            variant="primary"
                            class="min-h-10 flex-1 text-xs"
                            onclick={() => openEntry(goal, 'deposit')}
                        >
                            + Setor
                        </BevelButton>
                        <BevelButton
                            variant="ghost"
                            class="min-h-10 flex-1 text-xs"
                            onclick={() => openEntry(goal, 'withdraw')}
                        >
                            Tarik
                        </BevelButton>
                    </div>
                </div>
            </WindowCard>
        {/each}
        </div>
    {/if}
</div>

<BottomSheet bind:open={createOpen} title="Buat Target Tabungan">
    <form onsubmit={submitGoal} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nama Target
            <input
                type="text"
                bind:value={name}
                required
                maxlength={100}
                placeholder="mis. Dana Darurat"
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Target Nominal (Rp)
            <input
                type="text"
                inputmode="numeric"
                bind:value={targetInput}
                required
                class="money-nums min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Tanggal Target (Opsional)
            <input
                type="date"
                bind:value={targetDate}
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submittingGoal}
            class="w-full"
        >
            Simpan Target
        </BevelButton>
    </form>
</BottomSheet>

<BottomSheet
    bind:open={entryOpen}
    title={entryType === 'deposit' ? 'Setor Tabungan' : 'Tarik Tabungan'}
>
    <form onsubmit={submitEntry} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Nominal (Rp)
            <input
                type="text"
                inputmode="numeric"
                bind:value={entryAmountInput}
                required
                class="money-nums min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
            />
        </label>

        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Akun Sumber / Tujuan (Opsional)
            <select
                bind:value={entryAccountId}
                class="min-h-11 rounded-sm border-2 border-ink bg-paper px-3 text-xs font-normal"
            >
                <option value="">Di luar dompet (Celengan/Emas)</option>
                {#each accounts as acc (acc.id)}
                    <option value={String(acc.id)}>{acc.name}</option>
                {/each}
            </select>
        </label>

        <BevelButton
            type="submit"
            variant="primary"
            loading={submittingEntry}
            class="w-full"
        >
            Simpan
        </BevelButton>
    </form>
</BottomSheet>
