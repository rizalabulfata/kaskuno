<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { dashboard, login, register } from '@/routes';
    import { accept as acceptJoin } from '@/routes/workspaces/join';

    let {
        token,
        status,
        alreadyMember,
        invitation,
    }: {
        token: string;
        status: 'valid' | 'not_found' | 'revoked' | 'expired' | 'unavailable';
        alreadyMember: boolean;
        invitation: {
            workspace_name: string;
            workspace_type: string;
            role: string;
            role_label: string;
            inviter_name: string | null;
        } | null;
    } = $props();

    const user = $derived(
        (page.props as { auth?: { user?: { id: number } | null } })?.auth?.user,
    );
    let joining = $state(false);

    function acceptInvitation(): void {
        joining = true;
        router.post(acceptJoin(token).url, {}, {
            onFinish: () => {
                joining = false;
            },
        });
    }
</script>

<AppHead title="Gabung Workspace" />

<div class="mx-auto max-w-md">
    <WindowCard title="Undangan Workspace" tone="teal">
        {#if status !== 'valid' || !invitation}
            <div class="flex flex-col gap-3 text-sm">
                <p class="font-bold text-brick">
                    {#if status === 'expired'}
                        Tautan undangan ini sudah kedaluwarsa.
                    {:else if status === 'revoked'}
                        Undangan ini telah dicabut oleh admin.
                    {:else if status === 'unavailable'}
                        Undangan ini sudah mencapai batas penggunaan atau
                        workspace tidak lagi tersedia.
                    {:else}
                        Tautan undangan tidak ditemukan.
                    {/if}
                </p>
                <Link href={dashboard()} class="text-xs font-bold text-teal underline">
                    Kembali ke Beranda
                </Link>
            </div>
        {:else}
            <div class="flex flex-col gap-4">
                <div class="space-y-1">
                    <p class="text-xs font-bold text-ink-soft uppercase">
                        {invitation.workspace_type}
                    </p>
                    <h2 class="font-pixel text-3xl leading-none">
                        {invitation.workspace_name}
                    </h2>
                    {#if invitation.inviter_name}
                        <p class="text-xs text-ink-soft">
                            Diundang oleh <strong>{invitation.inviter_name}</strong>
                        </p>
                    {/if}
                    <div class="pt-1">
                        <Stamp label={`Peran: ${invitation.role_label}`} tone="mustard" />
                    </div>
                </div>

                {#if alreadyMember}
                    <p class="text-xs font-bold text-olive">
                        Anda sudah menjadi anggota workspace ini.
                    </p>
                    <Link href={dashboard()} class="block">
                        <BevelButton variant="primary" class="w-full">
                            Buka Beranda
                        </BevelButton>
                    </Link>
                {:else if user}
                    <BevelButton
                        variant="primary"
                        loading={joining}
                        class="w-full"
                        onclick={acceptInvitation}
                    >
                        Gabung Sekarang
                    </BevelButton>
                {:else}
                    <p class="text-xs text-ink-soft">
                        Masuk atau daftar akun KasKuno untuk menerima undangan
                        ini.
                    </p>
                    <div class="grid grid-cols-2 gap-2">
                        <Link href={login()} class="block">
                            <BevelButton variant="primary" class="w-full">
                                Masuk
                            </BevelButton>
                        </Link>
                        <Link href={register()} class="block">
                            <BevelButton variant="accent" class="w-full">
                                Daftar
                            </BevelButton>
                        </Link>
                    </div>
                {/if}
            </div>
        {/if}
    </WindowCard>
</div>
