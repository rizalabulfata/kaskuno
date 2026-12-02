<script lang="ts">
    import { Link } from '@inertiajs/svelte';
    import type { Snippet } from 'svelte';
    import { currentUrlState } from '@/lib/currentUrl.svelte';
    import { toUrl } from '@/lib/utils';
    import { edit as editAppearance } from '@/routes/appearance';
    import { edit as editChannels } from '@/routes/channels';
    import { edit as editProfile } from '@/routes/profile';
    import { edit as editSecurity } from '@/routes/security';
    import { index as workspacesIndex } from '@/routes/workspaces';
    import type { NavItem } from '@/types';

    let {
        children,
    }: {
        children?: Snippet;
    } = $props();

    const sidebarNavItems: NavItem[] = [
        {
            title: 'Profil',
            href: editProfile(),
        },
        {
            title: 'Keamanan',
            href: editSecurity(),
        },
        {
            title: 'Tampilan',
            href: editAppearance(),
        },
        {
            title: 'Hubungkan Chat',
            href: editChannels(),
        },
        {
            title: 'Workspace',
            href: workspacesIndex(),
        },
    ];

    const url = currentUrlState();
</script>

<div class="flex flex-col gap-6">
    <div class="border-b-2 border-frame/20 pb-3">
        <h2 class="font-display text-2xl leading-none font-bold uppercase">
            Pengaturan
        </h2>
        <p class="mt-1 text-xs text-ink-soft">
            Kelola profil, keamanan, tampilan, dan workspace kamu.
        </p>
    </div>

    <div class="flex flex-col gap-6 lg:flex-row lg:items-start">
        <aside class="w-full lg:w-52 lg:shrink-0">
            <nav
                class="flex flex-wrap gap-1.5 lg:flex-col"
                aria-label="Navigasi pengaturan"
            >
                {#each sidebarNavItems as item (toUrl(item.href))}
                    {@const active = url.isCurrentUrl(
                        item.href,
                        url.currentUrl,
                    )}
                    <Link
                        href={toUrl(item.href)}
                        aria-current={active ? 'page' : undefined}
                        class="flex min-h-10 items-center px-3 py-2 text-xs font-bold radius-theme transition-colors {active
                            ? 'frame bg-mustard text-ink elevate-sm'
                            : 'border border-frame/30 bg-paper-2 text-ink-soft hover:bg-paper hover:text-ink'}"
                    >
                        {item.title}
                    </Link>
                {/each}
            </nav>
        </aside>

        <div class="min-w-0 flex-1">
            <section class="max-w-2xl space-y-6">
                {@render children?.()}
            </section>
        </div>
    </div>
</div>
