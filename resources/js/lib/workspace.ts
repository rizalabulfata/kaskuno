import { page } from '@inertiajs/svelte';
import type {
    CurrentWorkspace,
    WorkspacePermission,
    WorkspaceSummary,
} from '@/types/workspace';

export function getCurrentWorkspace(): CurrentWorkspace | null {
    return (
        (page.props as { workspace?: CurrentWorkspace | null })?.workspace ??
        null
    );
}

export function getWorkspaces(): WorkspaceSummary[] {
    return (
        (page.props as { workspaces?: WorkspaceSummary[] })?.workspaces ?? []
    );
}

export function can(permission: WorkspacePermission): boolean {
    const workspace = getCurrentWorkspace();
    if (!workspace) {
        return false;
    }

    return workspace.permissions.includes(permission);
}

export function isMultiMember(): boolean {
    const workspace = getCurrentWorkspace();

    return (workspace?.member_count ?? 1) > 1;
}

export function userInitials(name: string | null | undefined): string {
    const trimmed = name?.trim() ?? '';
    if (!trimmed) {
        return '?';
    }

    const parts = trimmed.split(/\s+/);
    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }

    return `${parts[0][0] ?? ''}${parts[1][0] ?? ''}`.toUpperCase();
}

const CHIP_TONES = [
    'bg-teal text-primary-foreground',
    'bg-mustard text-ink',
    'bg-olive text-primary-foreground',
    'bg-plum text-primary-foreground',
    'bg-brick text-primary-foreground',
] as const;

export function userChipTone(userId: number | null | undefined): string {
    if (userId === null || userId === undefined || userId < 0) {
        return 'bg-paper text-ink-soft';
    }

    return CHIP_TONES[userId % CHIP_TONES.length];
}
