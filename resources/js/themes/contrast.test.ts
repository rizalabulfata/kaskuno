/// <reference types="node" />
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { gzipSync } from 'node:zlib';
import { describe, expect, it } from 'vitest';
import { REQUIRED_TOKENS, THEMES } from './registry';

const ROOT = fileURLToPath(new URL('../../..', import.meta.url));

function parseCssVars(block: string): Record<string, string> {
    const vars: Record<string, string> = {};
    const regex = /(--[a-z0-9-]+)\s*:\s*([^;]+);/gi;
    let match: RegExpExecArray | null;
    while ((match = regex.exec(block)) !== null) {
        vars[match[1]] = match[2].trim();
    }

    return vars;
}

function extractThemeModes(css: string): {
    light: Record<string, string>;
    dark: Record<string, string>;
} {
    const blocks = css.split(/\{|\}/);
    let lightBlock = '';
    let darkBlock = '';

    for (let i = 0; i < blocks.length - 1; i += 2) {
        const selector = blocks[i].trim();
        const body = blocks[i + 1] ?? '';
        if (selector.includes('.dark')) {
            darkBlock += `\n${body}`;
        } else if (selector.includes('[data-theme')) {
            lightBlock += `\n${body}`;
        }
    }

    const light = parseCssVars(lightBlock);
    const dark = { ...light, ...parseCssVars(darkBlock) };

    return { light, dark };
}

function resolveColor(
    value: string,
    vars: Record<string, string>,
    depth = 0,
): string {
    if (depth > 5) {
        return value;
    }
    const varMatch = /^var\((--[a-z0-9-]+)\)$/i.exec(value.trim());
    if (varMatch && vars[varMatch[1]]) {
        return resolveColor(vars[varMatch[1]], vars, depth + 1);
    }

    return value.trim();
}

function hexToRgb(hex: string): [number, number, number] {
    const clean = hex.replace('#', '');
    if (clean.length === 3) {
        return [
            Number.parseInt(clean[0] + clean[0], 16),
            Number.parseInt(clean[1] + clean[1], 16),
            Number.parseInt(clean[2] + clean[2], 16),
        ];
    }

    return [
        Number.parseInt(clean.slice(0, 2), 16),
        Number.parseInt(clean.slice(2, 4), 16),
        Number.parseInt(clean.slice(4, 6), 16),
    ];
}

function relativeLuminance(hex: string): number {
    const [r, g, b] = hexToRgb(hex).map((channel) => {
        const c = channel / 255;

        return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    });

    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}

function contrastRatio(fgHex: string, bgHex: string): number {
    const l1 = relativeLuminance(fgHex);
    const l2 = relativeLuminance(bgHex);
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);

    return (lighter + 0.05) / (darker + 0.05);
}

describe('theme registry, contract, budget, and WCAG AA contrast', () => {
    it('keeps TS registry IDs in 1:1 parity with app/Enums/ThemeId.php', () => {
        const phpEnum = readFileSync(
            resolve(ROOT, 'app/Enums/ThemeId.php'),
            'utf8',
        );
        const phpIds = Array.from(
            phpEnum.matchAll(/case\s+\w+\s*=\s*'([a-z0-9_-]+)'/g),
            (m) => m[1],
        );
        const tsIds = THEMES.map((t) => t.id);

        expect(tsIds.sort()).toEqual(phpIds.sort());
    });

    it.each(THEMES)(
        'defines all required tokens and stays <= 2 KB gz for $id',
        (theme) => {
            const cssPath = resolve(
                ROOT,
                `resources/css/themes/${theme.id}.css`,
            );
            const css = readFileSync(cssPath, 'utf8');

            const gzBytes = gzipSync(css).byteLength;
            expect(gzBytes).toBeLessThanOrEqual(2048);

            const { light, dark } = extractThemeModes(css);
            for (const token of REQUIRED_TOKENS) {
                expect(
                    light[token],
                    `${theme.id} light missing ${token}`,
                ).toBeTruthy();
                expect(
                    dark[token],
                    `${theme.id} dark missing ${token}`,
                ).toBeTruthy();
            }
        },
    );

    it.each(THEMES)(
        'passes WCAG AA contrast ratios in light and dark modes for $id',
        (theme) => {
            const cssPath = resolve(
                ROOT,
                `resources/css/themes/${theme.id}.css`,
            );
            const css = readFileSync(cssPath, 'utf8');
            const modes = extractThemeModes(css);

            const pairs: Array<{ fg: string; bg: string; min: number }> = [
                { fg: '--ink', bg: '--paper', min: 4.5 },
                { fg: '--ink', bg: '--paper-2', min: 4.5 },
                { fg: '--ink-soft', bg: '--paper', min: 4.5 },
                { fg: '--ink-soft', bg: '--paper-2', min: 4.5 },
                { fg: '--primary-foreground', bg: '--teal', min: 4.5 },
                { fg: '--accent-foreground', bg: '--mustard', min: 4.5 },
                { fg: '--primary-foreground', bg: '--brick', min: 4.5 },
                { fg: '--frame', bg: '--paper', min: 3.0 },
            ];

            for (const [modeName, vars] of Object.entries(modes)) {
                for (const pair of pairs) {
                    const fgHex = resolveColor(vars[pair.fg], vars);
                    const bgHex = resolveColor(vars[pair.bg], vars);
                    const ratio = contrastRatio(fgHex, bgHex);
                    expect(
                        ratio,
                        `${theme.id}.${modeName} ${pair.fg} (${fgHex}) on ${pair.bg} (${bgHex}) = ${ratio.toFixed(2)} < ${pair.min}`,
                    ).toBeGreaterThanOrEqual(pair.min);
                }
            }
        },
    );
});
