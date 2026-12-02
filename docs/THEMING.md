# KasKuno Theming Guide

KasKuno themes are **CSS-variable packs** selected by `data-theme="<id>"` on `<html>`, orthogonal to light/dark mode (`.dark`) and retro effects (`data-retro="full|light|off"`).

## Adding a New Theme (5 Steps)

1. **Create `resources/css/themes/<id>.css`**: Define all `REQUIRED_TOKENS` for `[data-theme='<id>']` (light) and `[data-theme='<id>'].dark` (dark). Keep the file ≤ 2 KB gzipped.
2. **Import in `resources/css/app.css`**: Add `@import './themes/<id>.css';`.
3. **Register in `resources/js/themes/registry.ts`**: Add the `ThemeDef` entry to `THEMES` and `ThemeId` union.
4. **Mirror in `app/Enums/ThemeId.php`**: Add the matching enum case and `label()`, plus `metaColors` in `app/Http/Middleware/HandleAppearance.php`.
5. **Verify contract, budget & contrast**: Run `npm test` (`contrast.test.ts` checks enum parity, required tokens, ≤ 2 KB gzip budget, and WCAG AA contrast ratios).

## Verification Commands

- `npm test` — Runs `resources/js/themes/contrast.test.ts` (parity, tokens, ≤ 2 KB gz budget, WCAG AA contrast).
- `npm run build` — Verifies Tailwind v4 `@utility` compilation and CSS bundle size.
- Local visual QA: visit `/dev/theme-lab` when `APP_ENV=local`.
