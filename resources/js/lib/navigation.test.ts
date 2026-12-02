import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({
    page: { props: {} },
}));

import { getPrimaryNavItems, getSecondaryNavItems } from './navigation';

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
});
