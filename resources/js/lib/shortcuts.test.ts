import { describe, expect, it, vi } from 'vitest';
import { createShortcutHandler, isTypingTarget } from './shortcuts.svelte';

describe('shortcuts', () => {
    it('detects typing targets properly', () => {
        expect(
            isTypingTarget({ tagName: 'INPUT' } as unknown as EventTarget),
        ).toBe(true);
        expect(
            isTypingTarget({ tagName: 'TEXTAREA' } as unknown as EventTarget),
        ).toBe(true);
        expect(
            isTypingTarget({ tagName: 'SELECT' } as unknown as EventTarget),
        ).toBe(true);
        expect(
            isTypingTarget({
                tagName: 'DIV',
                isContentEditable: true,
            } as unknown as EventTarget),
        ).toBe(true);
        expect(
            isTypingTarget({ tagName: 'BUTTON' } as unknown as EventTarget),
        ).toBe(false);
    });

    it('ignores shortcuts while typing and handles single keys and g-chords', () => {
        const onNewTransaction = vi.fn();
        const onFocusSearch = vi.fn();
        const onNavigate = vi.fn();
        const onToggleHelp = vi.fn();

        const handler = createShortcutHandler({
            onNewTransaction,
            onFocusSearch,
            onNavigate,
            onToggleHelp,
        });

        handler({
            key: 'n',
            ctrlKey: false,
            metaKey: false,
            altKey: false,
            target: { tagName: 'INPUT' } as unknown as EventTarget,
            preventDefault: vi.fn(),
        } as unknown as KeyboardEvent);
        expect(onNewTransaction).not.toHaveBeenCalled();

        handler({
            key: 'n',
            ctrlKey: false,
            metaKey: false,
            altKey: false,
            target: { tagName: 'BODY' } as unknown as EventTarget,
            preventDefault: vi.fn(),
        } as unknown as KeyboardEvent);
        expect(onNewTransaction).toHaveBeenCalledTimes(1);

        handler({
            key: 'g',
            ctrlKey: false,
            metaKey: false,
            altKey: false,
            target: { tagName: 'BODY' } as unknown as EventTarget,
            preventDefault: vi.fn(),
        } as unknown as KeyboardEvent);
        handler({
            key: 't',
            ctrlKey: false,
            metaKey: false,
            altKey: false,
            target: { tagName: 'BODY' } as unknown as EventTarget,
            preventDefault: vi.fn(),
        } as unknown as KeyboardEvent);
        expect(onNavigate).toHaveBeenCalledWith('t');

        handler({
            key: '?',
            ctrlKey: false,
            metaKey: false,
            altKey: false,
            target: { tagName: 'BODY' } as unknown as EventTarget,
            preventDefault: vi.fn(),
        } as unknown as KeyboardEvent);
        expect(onToggleHelp).toHaveBeenCalledTimes(1);
    });
});
