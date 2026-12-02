<script lang="ts">
    import { Link, page, router } from '@inertiajs/svelte';
    import AppHead from '@/components/AppHead.svelte';
    import BevelButton from '@/components/retro/BevelButton.svelte';
    import BottomSheet from '@/components/retro/BottomSheet.svelte';
    import Stamp from '@/components/retro/Stamp.svelte';
    import WindowCard from '@/components/retro/WindowCard.svelte';
    import { showRetroToast } from '@/lib/toast.svelte';
    import { can, userChipTone, userInitials } from '@/lib/workspace';
    import {
        index as workspacesIndex,
        leave as leaveWorkspace,
        transfer as transferOwnership,
    } from '@/routes/workspaces';
    import {
        destroy as revokeInvitation,
        store as storeInvitation,
    } from '@/routes/workspaces/invitations';
    import {
        destroy as removeMember,
        update as updateMemberRole,
    } from '@/routes/workspaces/members';

    type MemberRow = {
        id: number;
        user_id: number;
        name: string;
        email: string;
        role: 'owner' | 'admin' | 'member' | 'viewer';
        role_label: string;
        joined_at: string;
    };

    type InvitationRow = {
        id: number;
        role: string;
        role_label: string;
        email: string | null;
        max_uses: number | null;
        used_count: number;
        expires_at: string;
    };

    let {
        targetWorkspace,
        members,
        invitations,
    }: {
        targetWorkspace: {
            id: number;
            name: string;
            type: string;
            is_personal: boolean;
            owner_id: number;
        };
        members: MemberRow[];
        invitations: InvitationRow[];
    } = $props();

    const authUserId = $derived(
        (page.props as { auth?: { user?: { id: number } } })?.auth?.user?.id,
    );
    const inviteLink = $derived(
        (page.props as { inviteLink?: string | null })?.inviteLink ?? null,
    );

    const canManageMembers = $derived(
        can('manage_members') && !targetWorkspace.is_personal,
    );
    const isOwner = $derived(targetWorkspace.owner_id === authUserId);
    const canLeave = $derived(can('leave') && !targetWorkspace.is_personal);

    let inviteOpen = $state(false);
    let inviteRole = $state<'admin' | 'member' | 'viewer'>('member');
    let inviteDays = $state(7);
    let inviteMaxUses = $state<number>(1);
    let inviting = $state(false);

    function createInvite(event: SubmitEvent): void {
        event.preventDefault();
        inviting = true;

        router.post(
            storeInvitation(targetWorkspace.id).url,
            {
                role: inviteRole,
                expires_in_days: Number(inviteDays),
                max_uses: inviteMaxUses > 0 ? Number(inviteMaxUses) : null,
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    inviting = false;
                },
                onSuccess: () => {
                    inviteOpen = false;
                },
            },
        );
    }

    async function copyInviteLink(link: string): Promise<void> {
        if (typeof navigator !== 'undefined' && navigator.clipboard) {
            await navigator.clipboard.writeText(link);
            showRetroToast('Tautan undangan disalin.', { variant: 'success' });
        }
    }

    async function shareInviteLink(link: string): Promise<void> {
        if (typeof navigator !== 'undefined' && 'share' in navigator) {
            try {
                await navigator.share({
                    title: `Gabung ${targetWorkspace.name} di KasKuno`,
                    url: link,
                });
                return;
            } catch {
                // Fallback to copy
            }
        }
        await copyInviteLink(link);
    }

    function whatsappUrl(link: string): string {
        const text = `Yuk gabung workspace "${targetWorkspace.name}" di KasKuno: ${link}`;

        return `https://wa.me/?text=${encodeURIComponent(text)}`;
    }

    function canModifyTarget(member: MemberRow): boolean {
        if (member.role === 'owner' || member.user_id === authUserId) {
            return false;
        }
        if (isOwner) {
            return true;
        }

        return (
            canManageMembers &&
            (member.role === 'member' || member.role === 'viewer')
        );
    }
</script>

<AppHead title={`Anggota · ${targetWorkspace.name}`} />

<div class="flex flex-col gap-4">
    <div class="flex items-center justify-between gap-2">
        <Link
            href={workspacesIndex()}
            class="text-xs font-bold text-teal underline"
        >
            ← Daftar Workspace
        </Link>
        {#if canManageMembers}
            <BevelButton variant="primary" onclick={() => (inviteOpen = true)}>
                + Undang Anggota
            </BevelButton>
        {/if}
    </div>

    {#if inviteLink}
        <WindowCard title="Tautan Undangan Siap Dibagikan" tone="mustard">
            <div class="flex flex-col gap-2">
                <input
                    type="text"
                    readonly
                    value={inviteLink}
                    class="min-h-10 w-full rounded-sm border-2 border-ink bg-paper px-2 font-mono text-xs"
                />
                <div class="grid grid-cols-3 gap-2">
                    <BevelButton
                        variant="accent"
                        class="text-xs"
                        onclick={() => copyInviteLink(inviteLink)}
                    >
                        Salin
                    </BevelButton>
                    <BevelButton
                        variant="ghost"
                        class="text-xs"
                        onclick={() => shareInviteLink(inviteLink)}
                    >
                        Bagikan
                    </BevelButton>
                    <a
                        href={whatsappUrl(inviteLink)}
                        target="_blank"
                        rel="noopener noreferrer"
                        class="retro-shadow-sm flex min-h-10 items-center justify-center rounded-sm border-2 border-ink bg-olive px-2 text-xs font-bold text-primary-foreground"
                    >
                        WhatsApp
                    </a>
                </div>
            </div>
        </WindowCard>
    {/if}

    <WindowCard title={`Anggota (${members.length})`} tone="teal">
        <div class="flex flex-col gap-3">
            {#each members as member (member.id)}
                <div
                    class="flex flex-col gap-2 border-b border-ink/15 pb-3 last:border-b-0 last:pb-0"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-2.5">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-sm border-2 border-ink text-xs font-bold {userChipTone(
                                    member.user_id,
                                )}"
                            >
                                {userInitials(member.name)}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">
                                    {member.name}
                                    {#if member.user_id === authUserId}
                                        <span class="text-xs text-ink-soft">
                                            (Anda)
                                        </span>
                                    {/if}
                                </p>
                                <p class="truncate text-[11px] text-ink-soft">
                                    Bergabung {member.joined_at}
                                </p>
                            </div>
                        </div>
                        <Stamp
                            label={member.role_label}
                            tone={member.role === 'owner'
                                ? 'olive'
                                : member.role === 'admin'
                                  ? 'plum'
                                  : 'mustard'}
                        />
                    </div>

                    {#if canModifyTarget(member)}
                        <div class="flex flex-wrap items-center gap-2 pl-11">
                            <select
                                value={member.role}
                                onchange={(e) =>
                                    router.put(
                                        updateMemberRole([
                                            targetWorkspace.id,
                                            member.id,
                                        ]).url,
                                        {
                                            role: (
                                                e.currentTarget as HTMLSelectElement
                                            ).value,
                                        },
                                        { preserveScroll: true },
                                    )}
                                class="min-h-8 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-bold"
                            >
                                {#if isOwner}
                                    <option value="admin">Admin</option>
                                {/if}
                                <option value="member">Anggota</option>
                                <option value="viewer">Pengamat</option>
                            </select>

                            {#if isOwner && !targetWorkspace.is_personal}
                                <button
                                    type="button"
                                    onclick={() =>
                                        router.post(
                                            transferOwnership(
                                                targetWorkspace.id,
                                            ).url,
                                            { member_id: member.id },
                                            { preserveScroll: true },
                                        )}
                                    class="min-h-8 rounded-sm border border-ink bg-paper px-2 text-xs font-bold"
                                >
                                    Jadikan Pemilik
                                </button>
                            {/if}

                            <button
                                type="button"
                                onclick={() =>
                                    router.delete(
                                        removeMember([
                                            targetWorkspace.id,
                                            member.id,
                                        ]).url,
                                        { preserveScroll: true },
                                    )}
                                class="min-h-8 rounded-sm border border-brick bg-paper px-2 text-xs font-bold text-brick"
                            >
                                Keluarkan
                            </button>
                        </div>
                    {/if}
                </div>
            {/each}
        </div>
    </WindowCard>

    {#if canManageMembers && invitations.length > 0}
        <WindowCard title="Undangan Aktif" tone="plum">
            <div class="flex flex-col gap-2">
                {#each invitations as inv (inv.id)}
                    <div
                        class="flex items-center justify-between gap-2 border-b border-ink/15 pb-2 last:border-b-0 last:pb-0"
                    >
                        <div class="text-xs">
                            <p class="font-bold">Peran: {inv.role_label}</p>
                            <p class="text-[11px] text-ink-soft">
                                Terpakai {inv.used_count}/{inv.max_uses ?? '∞'}
                            </p>
                        </div>
                        <button
                            type="button"
                            onclick={() =>
                                router.delete(
                                    revokeInvitation([
                                        targetWorkspace.id,
                                        inv.id,
                                    ]).url,
                                    { preserveScroll: true },
                                )}
                            class="min-h-8 rounded-sm border border-brick bg-paper px-2.5 text-xs font-bold text-brick"
                        >
                            Cabut
                        </button>
                    </div>
                {/each}
            </div>
        </WindowCard>
    {/if}

    {#if canLeave}
        <BevelButton
            variant="danger"
            class="w-full"
            onclick={() => router.post(leaveWorkspace(targetWorkspace.id).url)}
        >
            Keluar dari Workspace
        </BevelButton>
    {/if}
</div>

<BottomSheet bind:open={inviteOpen} title="Undang Anggota">
    <form onsubmit={createInvite} class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-xs font-bold uppercase">
            Peran
            <select
                bind:value={inviteRole}
                class="min-h-10 rounded-sm border-2 border-ink bg-paper px-2 text-xs font-normal"
            >
                <option value="member">Anggota (Catat &amp; ubah milik sendiri)</option>
                <option value="viewer">Pengamat (Hanya baca)</option>
                {#if isOwner}
                    <option value="admin">Admin (Kelola penuh)</option>
                {/if}
            </select>
        </label>

        <div class="grid grid-cols-2 gap-2">
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Berlaku (hari)
                <input
                    type="number"
                    min={1}
                    max={30}
                    bind:value={inviteDays}
                    class="min-h-10 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
                />
            </label>
            <label class="flex flex-col gap-1 text-xs font-bold uppercase">
                Maks. Pakai (0 = ∞)
                <input
                    type="number"
                    min={0}
                    max={100}
                    bind:value={inviteMaxUses}
                    class="min-h-10 rounded-sm border-2 border-ink bg-paper px-3 text-sm font-normal"
                />
            </label>
        </div>

        <BevelButton
            type="submit"
            variant="primary"
            loading={inviting}
            class="w-full"
        >
            Buat Tautan Undangan
        </BevelButton>
    </form>
</BottomSheet>
