import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({
    page: { props: {} },
}));

import {
    getPrimaryNavItems,
    getSecondaryNavItems,
    isNavItemActive,
} from './navigation';

describe('navigation', () => {
    it('returns the three primary nav items', () => {
        const items = getPrimaryNavItems();

        expect(items.map((item) => item.id)).toEqual([
            'dashboard',
            'transactions',
            'budgets',
        ]);
        expect(items.every((item) => item.href.url.startsWith('/'))).toBe(true);
    });

    it('omits workspace-scoped member and activity links when workspaceId is missing', () => {
        const items = getSecondaryNavItems(null);
        const ids = items.map((item) => item.id);

        expect(ids).toContain('accounts');
        expect(ids).toContain('workspaces');
        expect(ids).toContain('settings');
        expect(ids).not.toContain('workspace-members');
        expect(ids).not.toContain('workspace-activity');
    });

    it('includes workspace-scoped member and activity links when workspaceId is provided', () => {
        const items = getSecondaryNavItems(42);
        const ids = items.map((item) => item.id);

        expect(ids).toContain('workspace-members');
        expect(ids).toContain('workspace-activity');

        const membersItem = items.find(
            (item) => item.id === 'workspace-members',
        );
        expect(membersItem?.href.url).toBe('/workspaces/42/members');
    });

    it('matches active state accurately for nested settings, debts, and workspace pages', () => {
        const primary = getPrimaryNavItems();
        const secondary = getSecondaryNavItems(5);
        const all = [...primary, ...secondary];

        const byId = (id: string) => all.find((item) => item.id === id)!;

        expect(isNavItemActive(byId('dashboard'), '/dashboard')).toBe(true);
        expect(isNavItemActive(byId('dashboard'), '/transactions')).toBe(false);
        expect(isNavItemActive(byId('debts'), '/debts/12')).toBe(true);
        expect(isNavItemActive(byId('settings'), '/settings/appearance')).toBe(
            true,
        );
        expect(
            isNavItemActive(byId('workspaces'), '/workspaces/5/settings'),
        ).toBe(true);
        expect(
            isNavItemActive(byId('workspaces'), '/workspaces/5/members'),
        ).toBe(false);
        expect(
            isNavItemActive(byId('workspace-members'), '/workspaces/5/members'),
        ).toBe(true);
    });
});
