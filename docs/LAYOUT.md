# KasKuno Responsive Layout Guide

This document defines the responsive layout contract for KasKuno across mobile, tablet, and desktop viewports.

## Breakpoints

| Viewport | Tailwind | Navigation | Content Container | Sheets & Drawers |
|---|---|---|---|---|
| `< 768px` (mobile) | default | Fixed bottom nav + center `[+]` FAB | Single column, `max-w-[540px] px-4 pt-4 pb-24` | Bottom sheet with touch drag-dismiss |
| `768px–1023px` (tablet) | `md:` | 64px icon rail sidebar (`SidebarNav`) with tooltips | `max-w-6xl px-6 pb-8`, 2-col card grids (`md:grid-cols-2`) | 420px right drawer |
| `≥ 1024px` (desktop) | `lg:` | 240px collapsible sidebar (`SidebarNav`, persisted in `localStorage`) | `max-w-6xl px-6 pb-8`, 12-col dashboard (`lg:grid-cols-12`), 3-col card grids (`xl:grid-cols-3`), tables | 420px right drawer |

## Landmarks & Accessibility

- Skip link (`Lewati ke konten`) jumps directly to `#main-content`.
- Semantic landmarks: `<aside aria-label="Navigasi samping">`, `<header>`, `<main id="main-content">`, and mobile `<nav aria-label="Navigasi utama">`.
- `BottomSheet` locks body scroll, traps `Tab` / `Shift+Tab` focus inside the dialog, closes on `Escape`, and restores focus to the trigger element on close.

## Grid Patterns

- **Dashboard**: `Marquee` and onboarding card span full width. Main content uses `grid-cols-1 lg:grid-cols-12 gap-4` (left 8 cols: balance, budgets, recent transactions; right 4 cols: debts/savings, member contribution, streak counter).
- **Resource pages** (Accounts, Categories, Budgets, Debts, Savings, Recurring): summary cards span full width; card lists use `grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3`.
- **Transactions**: `<lg` renders day-grouped cards; `≥lg` renders `TransactionsTable` with sticky header, server-side sort (`date`, `amount`), and inline filters.
- **Reports**: Net Worth spans full width; Cash Flow and Expense by Category sit in `grid-cols-1 lg:grid-cols-2 gap-4`.
