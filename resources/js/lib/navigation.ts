import type { PixelIconName } from '@/components/retro/PixelIcon.svelte';
import { t } from '@/lib/i18n';
import { dashboard } from '@/routes';
import { index as accountsIndex } from '@/routes/accounts';
import { index as budgetsIndex } from '@/routes/budgets';
import { index as categoriesIndex } from '@/routes/categories';
import { index as debtsIndex } from '@/routes/debts';
import { index as inboxIndex } from '@/routes/inbox';
import { edit as editProfile } from '@/routes/profile';
import { index as recurringIndex } from '@/routes/recurring';
import { index as reportsIndex } from '@/routes/reports';
import { index as savingsIndex } from '@/routes/savings';
import { index as transactionsIndex } from '@/routes/transactions';
import { index as workspacesIndex } from '@/routes/workspaces';
import { index as workspaceActivityIndex } from '@/routes/workspaces/activity';
import { index as workspaceMembersIndex } from '@/routes/workspaces/members';
import type { RouteDefinition } from '@/wayfinder';

export type NavigationItem = {
    id: string;
    label: string;
    href: RouteDefinition<'get'>;
    icon: PixelIconName;
    section: 'primary' | 'more' | 'workspace' | 'settings';
    spanFullOnMobile?: boolean;
    badge?: 'inbox';
};

/**
 * Primary navigation links displayed in the mobile bottom bar and top of the sidebar.
 */
export function getPrimaryNavItems(): NavigationItem[] {
    return [
        {
            id: 'dashboard',
            label: t('nav.dashboard'),
            href: dashboard(),
            icon: 'home',
            section: 'primary',
        },
        {
            id: 'transactions',
            label: t('nav.transactions'),
            href: transactionsIndex(),
            icon: 'list',
            section: 'primary',
        },
        {
            id: 'budgets',
            label: t('nav.budgets'),
            href: budgetsIndex(),
            icon: 'budget',
            section: 'primary',
        },
    ];
}

/**
 * Secondary navigation links displayed in the mobile "Lainnya" sheet and sidebar.
 */
export function getSecondaryNavItems(
    workspaceId?: number | null,
): NavigationItem[] {
    const items: NavigationItem[] = [
        {
            id: 'accounts',
            label: t('more_menu.accounts'),
            href: accountsIndex(),
            icon: 'wallet',
            section: 'more',
        },
        {
            id: 'categories',
            label: t('more_menu.categories'),
            href: categoriesIndex(),
            icon: 'tag',
            section: 'more',
        },
        {
            id: 'debts',
            label: t('more_menu.debts'),
            href: debtsIndex(),
            icon: 'debt',
            section: 'more',
        },
        {
            id: 'savings',
            label: t('more_menu.savings'),
            href: savingsIndex(),
            icon: 'saving',
            section: 'more',
        },
        {
            id: 'reports',
            label: t('more_menu.reports'),
            href: reportsIndex(),
            icon: 'chart',
            section: 'more',
        },
        {
            id: 'recurring',
            label: t('more_menu.recurring'),
            href: recurringIndex(),
            icon: 'repeat',
            section: 'more',
        },
        {
            id: 'inbox',
            label: 'Kotak Masuk',
            href: inboxIndex(),
            icon: 'activity',
            section: 'more',
            badge: 'inbox',
        },
        {
            id: 'workspaces',
            label: 'Workspace',
            href: workspacesIndex(),
            icon: 'users',
            section: 'workspace',
        },
    ];

    if (workspaceId) {
        items.push(
            {
                id: 'workspace-members',
                label: 'Anggota',
                href: workspaceMembersIndex(workspaceId),
                icon: 'users',
                section: 'workspace',
            },
            {
                id: 'workspace-activity',
                label: 'Aktivitas Workspace',
                href: workspaceActivityIndex(workspaceId),
                icon: 'activity',
                section: 'workspace',
                spanFullOnMobile: true,
            },
        );
    }

    items.push({
        id: 'settings',
        label: t('more_menu.settings'),
        href: editProfile(),
        icon: 'settings',
        section: 'settings',
        spanFullOnMobile: true,
    });

    return items;
}

function normalizePath(path: string): string {
    if (path.length > 1 && path.endsWith('/')) {
        return path.slice(0, -1);
    }

    return path;
}

/**
 * Determine whether a navigation item should be highlighted as active for the current pathname.
 */
export function isNavItemActive(
    item: NavigationItem,
    currentPath: string,
): boolean {
    const current = normalizePath(currentPath);
    const target = normalizePath(item.href.url);

    if (item.id === 'settings') {
        return current === '/settings' || current.startsWith('/settings/');
    }

    if (item.id === 'workspaces') {
        return (
            current === '/workspaces' ||
            (current.startsWith('/workspaces/') &&
                !current.endsWith('/members') &&
                !current.endsWith('/activity'))
        );
    }

    if (item.id === 'debts') {
        return current === '/debts' || current.startsWith('/debts/');
    }

    return current === target;
}
