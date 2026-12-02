export type ShortcutRouteKey = 'd' | 't' | 'b' | 'h' | 's' | 'r' | 'i';

export function isTypingTarget(target: EventTarget | null): boolean {
    if (!target || typeof target !== 'object') {
        return false;
    }

    const el = target as {
        tagName?: string;
        isContentEditable?: boolean;
    };

    if (el.isContentEditable) {
        return true;
    }

    const tag = el.tagName?.toUpperCase();

    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT';
}

export function createShortcutHandler(actions: {
    onNewTransaction: () => void;
    onFocusSearch: () => void;
    onNavigate: (key: ShortcutRouteKey) => void;
    onToggleHelp: () => void;
}): (event: KeyboardEvent) => void {
    let awaitingGo = false;
    let goTimer: ReturnType<typeof setTimeout> | null = null;

    const resetGo = (): void => {
        awaitingGo = false;
        if (goTimer !== null) {
            clearTimeout(goTimer);
            goTimer = null;
        }
    };

    return (event: KeyboardEvent): void => {
        if (event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        if (isTypingTarget(event.target)) {
            return;
        }

        const key = event.key.toLowerCase();

        if (awaitingGo) {
            resetGo();
            if (
                key === 'd' ||
                key === 't' ||
                key === 'b' ||
                key === 'h' ||
                key === 's' ||
                key === 'r' ||
                key === 'i'
            ) {
                event.preventDefault();
                actions.onNavigate(key);
            }
            return;
        }

        if (key === 'g') {
            awaitingGo = true;
            goTimer = setTimeout(resetGo, 1000);
            return;
        }

        if (key === 'n') {
            event.preventDefault();
            actions.onNewTransaction();
            return;
        }

        if (event.key === '/') {
            event.preventDefault();
            actions.onFocusSearch();
            return;
        }

        if (event.key === '?') {
            event.preventDefault();
            actions.onToggleHelp();
        }
    };
}
