<script module lang="ts">
    import { index as inboxIndex } from '@/routes/inbox';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Kotak Masuk',
                href: inboxIndex(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import TransactionForm from '@/components/domain/TransactionForm.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { formatDate, formatMoney } from '@/lib/format';
    import { can } from '@/lib/workspace';
    import { confirm as confirmDraft, reject as rejectDraft } from '@/routes/inbox';

    type InboxDraft = {
        id: number;
        source: 'telegram' | 'whatsapp' | 'web';
        source_label: string;
        input_type: string;
        raw_text: string | null;
        confidence: number;
        parsed: {
            type?: 'income' | 'expense' | 'transfer';
            amount?: number | null;
            occurred_on?: string | null;
            account_id?: number | null;
            to_account_id?: number | null;
            category_id?: number | null;
            note?: string | null;
        };
        attachment_url: string | null;
        attachment_thumb_url: string | null;
        created_by_name: string;
        created_at: string | null;
    };

    let {
        drafts,
    }: {
        drafts: InboxDraft[];
    } = $props();

    const canCreate = $derived(can('create_transaction'));

    let editingDraft = $state<InboxDraft | null>(null);
    let editOpen = $state(false);

    $effect(() => {
        if (typeof window === 'undefined') {
            return;
        }
        const onFocus = (): void => {
            router.reload({ only: ['drafts', 'pendingInboxCount'] });
        };
        window.addEventListener('focus', onFocus);

        return () => window.removeEventListener('focus', onFocus);
    });

    function confirm(draft: InboxDraft): void {
        router.post(confirmDraft(draft.id).url, {}, { preserveScroll: true });
    }

    function reject(draft: InboxDraft): void {
        router.delete(rejectDraft(draft.id).url, { preserveScroll: true });
    }

    function openEdit(draft: InboxDraft): void {
        editingDraft = draft;
        editOpen = true;
    }
</script>

<AppHead title="Kotak Masuk" />

<div class="flex flex-col gap-4">
    <WindowCard title="Kotak Masuk Catatan" tone="teal">
        <p class="text-xs text-ink-soft">
            Tinjau catatan dari Telegram, WhatsApp, atau scan struk sebelum
            masuk ke buku kas.
        </p>
    </WindowCard>

    {#if drafts.length === 0}
        <WindowCard title="Bersih!" tone="olive">
            <p class="text-sm text-ink-soft">
                Tidak ada draf yang menunggu konfirmasi.
            </p>
        </WindowCard>
    {:else}
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
            {#each drafts as draft (draft.id)}
                <WindowCard
                    title={`${draft.source_label} · ${draft.created_by_name}`}
                    tone={draft.confidence >= 80 ? 'teal' : 'mustard'}
                >
                    {#snippet headerRight()}
                        <Stamp
                            label={`${draft.confidence}%`}
                            tone={draft.confidence >= 80 ? 'olive' : 'mustard'}
                        />
                    {/snippet}

                    <div class="flex flex-col gap-3">
                        {#if draft.attachment_thumb_url}
                            <a
                                href={draft.attachment_url ?? '#'}
                                target="_blank"
                                rel="noreferrer"
                                class="block overflow-hidden border-2 border-frame bg-paper"
                            >
                                <img
                                    src={draft.attachment_thumb_url}
                                    alt="Pratinjau struk"
                                    class="h-36 w-full object-cover"
                                />
                            </a>
                        {/if}

                        <div>
                            <p class="money-nums font-pixel text-3xl leading-none">
                                {draft.parsed.amount
                                    ? formatMoney(draft.parsed.amount)
                                    : 'Nominal belum jelas'}
                            </p>
                            {#if draft.parsed.occurred_on}
                                <p class="mt-1 text-xs text-ink-soft">
                                    Tanggal: {formatDate(draft.parsed.occurred_on)}
                                </p>
                            {/if}
                            {#if draft.parsed.note}
                                <p class="text-xs font-bold">
                                    {draft.parsed.note}
                                </p>
                            {/if}
                        </div>

                        {#if canCreate}
                            <div class="grid grid-cols-3 gap-2">
                                <BevelButton
                                    variant="primary"
                                    class="min-h-9 px-2 text-xs"
                                    onclick={() => confirm(draft)}
                                >
                                    Simpan
                                </BevelButton>
                                <BevelButton
                                    variant="accent"
                                    class="min-h-9 px-2 text-xs"
                                    onclick={() => openEdit(draft)}
                                >
                                    Ubah
                                </BevelButton>
                                <BevelButton
                                    variant="danger"
                                    class="min-h-9 px-2 text-xs"
                                    onclick={() => reject(draft)}
                                >
                                    Buang
                                </BevelButton>
                            </div>
                        {/if}
                    </div>
                </WindowCard>
            {/each}
        </div>
    {/if}
</div>

<BottomSheet bind:open={editOpen} title="Ubah & Simpan Draf">
    {#if editOpen && editingDraft}
        <TransactionForm
            mode="create"
            initialValues={{
                type: editingDraft.parsed.type ?? 'expense',
                amount: editingDraft.parsed.amount ?? 0,
                account_id: editingDraft.parsed.account_id ?? undefined,
                to_account_id: editingDraft.parsed.to_account_id ?? undefined,
                category_id: editingDraft.parsed.category_id ?? undefined,
                occurred_on: editingDraft.parsed.occurred_on ?? undefined,
                note: editingDraft.parsed.note ?? undefined,
            }}
            onsuccess={() => {
                if (editingDraft) {
                    reject(editingDraft);
                }
                editOpen = false;
                editingDraft = null;
            }}
        />
    {/if}
</BottomSheet>
