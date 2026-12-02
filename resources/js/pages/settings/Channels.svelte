<script module lang="ts">
    import { edit as editChannels } from '@/routes/channels';

    export const layout = {
        breadcrumbs: [
            {
                title: 'Hubungkan Chat',
                href: editChannels(),
            },
        ],
    };
</script>

<script lang="ts">
    import { router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import SettingsLayout from '@/layouts/settings/Layout.svelte';
    import { showRetroToast } from '@/lib/toast.svelte';
    import {
        code as generateCode,
        destroy as destroyIdentity,
        test as testIdentity,
        update as updateIdentity,
    } from '@/routes/channels';

    type IdentityItem = {
        id: number;
        provider: 'telegram' | 'whatsapp';
        provider_label: string;
        external_id: string;
        external_username: string | null;
        default_workspace_id: number | null;
        account_id: number | null;
        auto_save_threshold: number | null;
        retention_days: number | null;
        last_seen_at: string | null;
    };

    type RecentLogItem = {
        id: number;
        provider: string;
        type: string;
        status: string;
        error: string | null;
        received_at: string;
    };

    let {
        identities,
        workspaces,
        accounts,
        recentLogs = [],
        botConfig,
        linkCode = null,
    }: {
        identities: IdentityItem[];
        workspaces: Array<{ id: number; name: string }>;
        accounts: Array<{ id: number; name: string }>;
        recentLogs?: RecentLogItem[];
        botConfig: {
            telegram_username: string | null;
            whatsapp_number: string | null;
        };
        linkCode: {
            code: string;
            expires_at: string;
            provider: string | null;
        } | null;
    } = $props();

    let generating = $state(false);

    function requestCode(provider?: 'telegram' | 'whatsapp'): void {
        generating = true;
        router.post(
            generateCode().url,
            { provider: provider ?? null },
            {
                preserveScroll: true,
                onFinish: () => (generating = false),
            },
        );
    }

    function copyCode(): void {
        if (!linkCode || typeof navigator === 'undefined') {
            return;
        }
        void navigator.clipboard?.writeText(linkCode.code);
        showRetroToast('Kode disalin ke papan klip.', { variant: 'success' });
    }

    function updateSetting(
        identity: IdentityItem,
        patch: Record<string, number | null>,
    ): void {
        router.put(updateIdentity(identity.id).url, patch, {
            preserveScroll: true,
        });
    }

    function unlinkIdentity(identity: IdentityItem): void {
        router.delete(destroyIdentity(identity.id).url, {
            preserveScroll: true,
        });
    }

    function sendTestMessage(identity: IdentityItem): void {
        router.post(testIdentity(identity.id).url, {}, { preserveScroll: true });
    }

    const telegramDeepLink = $derived(
        linkCode && botConfig.telegram_username
            ? `https://t.me/${botConfig.telegram_username}?start=${linkCode.code}`
            : null,
    );

    const whatsappDeepLink = $derived(
        linkCode && botConfig.whatsapp_number
            ? `https://wa.me/${botConfig.whatsapp_number}?text=${encodeURIComponent(`LINK ${linkCode.code}`)}`
            : null,
    );
</script>

<AppHead title="Hubungkan Chat" />

<SettingsLayout>
    <div class="flex flex-col gap-4">
        <WindowCard title="Hubungkan Chat (Telegram & WhatsApp)" tone="teal">
            <p class="text-xs text-ink-soft">
                Catat transaksi langsung dari chat dengan mengirim teks seperti
                <span class="font-bold text-ink">kopi 20rb</span> atau foto
                struk.
            </p>

            <div class="mt-3 flex flex-wrap gap-2">
                <BevelButton
                    variant="accent"
                    loading={generating}
                    onclick={() => requestCode('telegram')}
                >
                    Buat Kode Telegram
                </BevelButton>
                <BevelButton
                    variant="primary"
                    loading={generating}
                    onclick={() => requestCode('whatsapp')}
                >
                    Buat Kode WhatsApp
                </BevelButton>
            </div>

            {#if linkCode}
                <div
                    class="mt-4 rounded-sm border-2 border-frame bg-paper p-3"
                >
                    <p class="text-[11px] font-bold text-ink-soft uppercase">
                        Kode Tautan (Berlaku 10 Menit)
                    </p>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <p
                            class="font-mono text-2xl font-bold tracking-widest text-ink"
                        >
                            {linkCode.code}
                        </p>
                        <BevelButton
                            variant="ghost"
                            class="min-h-8 px-2.5 text-xs"
                            onclick={copyCode}
                        >
                            Salin
                        </BevelButton>
                    </div>
                    <p class="mt-2 text-xs text-ink-soft">
                        Telegram: kirim
                        <code class="font-bold">/start {linkCode.code}</code>
                        · WhatsApp: kirim
                        <code class="font-bold">LINK {linkCode.code}</code>
                    </p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        {#if telegramDeepLink}
                            <a
                                href={telegramDeepLink}
                                target="_blank"
                                rel="noreferrer"
                                class="border-2 border-frame bg-mustard px-2.5 py-1 text-xs font-bold text-ink radius-theme"
                            >
                                Buka Telegram
                            </a>
                        {/if}
                        {#if whatsappDeepLink}
                            <a
                                href={whatsappDeepLink}
                                target="_blank"
                                rel="noreferrer"
                                class="border-2 border-frame bg-teal px-2.5 py-1 text-xs font-bold text-primary-foreground radius-theme"
                            >
                                Buka WhatsApp
                            </a>
                        {/if}
                    </div>
                </div>
            {/if}
        </WindowCard>

        <WindowCard title="Akun Terhubung" tone="mustard">
            {#if identities.length === 0}
                <p class="text-sm text-ink-soft">
                    Belum ada akun chat terhubung.
                </p>
            {:else}
                <div class="flex flex-col gap-3">
                    {#each identities as identity (identity.id)}
                        <div
                            class="rounded-sm border-2 border-frame bg-paper p-3"
                        >
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <div>
                                    <p class="text-xs font-bold uppercase">
                                        {identity.provider_label}
                                    </p>
                                    <p class="text-xs text-ink-soft">
                                        {identity.external_username
                                            ? `@${identity.external_username}`
                                            : identity.external_id}
                                    </p>
                                </div>
                                <div class="flex gap-2">
                                    <BevelButton
                                        variant="ghost"
                                        class="min-h-8 px-2.5 text-xs"
                                        onclick={() => sendTestMessage(identity)}
                                    >
                                        Kirim Pesan Tes
                                    </BevelButton>
                                    <BevelButton
                                        variant="danger"
                                        class="min-h-8 px-2.5 text-xs"
                                        onclick={() => unlinkIdentity(identity)}
                                    >
                                        Putuskan
                                    </BevelButton>
                                </div>
                            </div>

                            <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <label
                                    class="flex flex-col gap-1 text-[11px] font-bold uppercase"
                                >
                                    Workspace Default
                                    <select
                                        value={identity.default_workspace_id ??
                                            ''}
                                        onchange={(e) => {
                                            const val = (
                                                e.currentTarget as HTMLSelectElement
                                            ).value;
                                            updateSetting(identity, {
                                                default_workspace_id: val
                                                    ? Number(val)
                                                    : null,
                                            });
                                        }}
                                        class="min-h-9 rounded-sm border-2 border-frame bg-paper-2 px-2 text-xs font-normal"
                                    >
                                        {#each workspaces as ws (ws.id)}
                                            <option value={ws.id}
                                                >{ws.name}</option
                                            >
                                        {/each}
                                    </select>
                                </label>

                                <label
                                    class="flex flex-col gap-1 text-[11px] font-bold uppercase"
                                >
                                    Akun Default
                                    <select
                                        value={identity.account_id ?? ''}
                                        onchange={(e) => {
                                            const val = (
                                                e.currentTarget as HTMLSelectElement
                                            ).value;
                                            updateSetting(identity, {
                                                account_id: val
                                                    ? Number(val)
                                                    : null,
                                            });
                                        }}
                                        class="min-h-9 rounded-sm border-2 border-frame bg-paper-2 px-2 text-xs font-normal"
                                    >
                                        <option value="">Otomatis</option>
                                        {#each accounts as acc (acc.id)}
                                            <option value={acc.id}
                                                >{acc.name}</option
                                            >
                                        {/each}
                                    </select>
                                </label>

                                <label
                                    class="flex flex-col gap-1 text-[11px] font-bold uppercase"
                                >
                                    Simpan Otomatis
                                    <select
                                        value={identity.auto_save_threshold ??
                                            ''}
                                        onchange={(e) => {
                                            const val = (
                                                e.currentTarget as HTMLSelectElement
                                            ).value;
                                            updateSetting(identity, {
                                                auto_save_threshold: val
                                                    ? Number(val)
                                                    : null,
                                            });
                                        }}
                                        class="min-h-9 rounded-sm border-2 border-frame bg-paper-2 px-2 text-xs font-normal"
                                    >
                                        <option value=""
                                            >Mati (selalu konfirmasi)</option
                                        >
                                        <option value={80}
                                            >Keyakinan ≥ 80%</option
                                        >
                                        <option value={90}
                                            >Keyakinan ≥ 90%</option
                                        >
                                    </select>
                                </label>

                                <label
                                    class="flex flex-col gap-1 text-[11px] font-bold uppercase"
                                >
                                    Simpan Foto Struk
                                    <select
                                        value={identity.retention_days ?? 30}
                                        onchange={(e) => {
                                            const val = (
                                                e.currentTarget as HTMLSelectElement
                                            ).value;
                                            updateSetting(identity, {
                                                retention_days: Number(val),
                                            });
                                        }}
                                        class="min-h-9 rounded-sm border-2 border-frame bg-paper-2 px-2 text-xs font-normal"
                                    >
                                        <option value={0}
                                            >Hapus segera setelah disimpan</option
                                        >
                                        <option value={30}
                                            >30 hari (default)</option
                                        >
                                    </select>
                                </label>
                            </div>
                        </div>
                    {/each}
                </div>
            {/if}
        </WindowCard>

        <WindowCard title="Privasi &amp; Retensi Foto Struk" tone="ink">
            <p class="text-xs text-ink-soft">
                Foto struk disimpan secara privat (hanya anggota workspace yang
                dapat mengakses), metadata EXIF/GPS dihapus otomatis saat
                diunggah, dan berkas akan dihapus sesuai masa retensi yang kamu
                pilih (sesuai prinsip perlindungan data pribadi).
            </p>
        </WindowCard>

        <WindowCard title="Riwayat Bot" tone="plum">
            {#if recentLogs.length === 0}
                <p class="text-xs text-ink-soft">
                    Belum ada aktivitas pesan bot tercatat.
                </p>
            {:else}
                <div class="flex max-h-64 flex-col gap-2 overflow-y-auto">
                    {#each recentLogs as log (log.id)}
                        <div
                            class="flex items-center justify-between gap-2 border-b border-frame/15 pb-1.5 text-xs last:border-b-0 last:pb-0"
                        >
                            <div class="min-w-0">
                                <p class="font-bold">
                                    {log.provider} · {log.type}
                                </p>
                                {#if log.error}
                                    <p class="truncate text-[11px] text-brick">
                                        {log.error}
                                    </p>
                                {/if}
                            </div>
                            <span
                                class="shrink-0 border border-frame bg-paper px-1.5 py-0.5 text-[10px] font-bold uppercase"
                            >
                                {log.status}
                            </span>
                        </div>
                    {/each}
                </div>
            {/if}
        </WindowCard>
    </div>
</SettingsLayout>
