# Changelog

All notable changes to KasKuno will be documented in this file.

## [Unreleased] - Fase 1 & Fase 2

- Added **Accounts** module (`Account`, `AccountPolicy`, `CreateAccount`, `UpdateAccount`, `ArchiveAccount`, `DeleteAccount`, `accounts:reconcile` command, `/accounts` UI).
- Added **Categories** module (`Category`, `CategoryPolicy`, `SeedDefaultCategories`, merge/archive/CRUD, `/categories` UI).
- Added **Transactions & Quick Add** (`Transaction`, `TransactionPolicy`, atomic balance updates with `lockForUpdate()`, idempotency key support, `Keypad` with calculator, `QuickAddSheet`, `/transactions` with cursor pagination & filters).
- Added **Budgets** module (`Budget`, `BudgetProgressQuery`, `UpsertBudget`, `ChunkyProgress`, 80%/100% warnings, rollover support, `/budgets` UI).
- Added **Debts & Receivables** module (`Debt`, `CreateDebt`, `PayDebt`, `SettleDebt`, `Stamp`, `/debts` & `/debts/{id}` UI with WhatsApp summary copy).
- Added **Savings & Goals** module (`SavingGoal`, `SavingEntry`, `RecordSavingEntry`, `/savings` UI).
- Added **Dashboard, Onboarding, Settings Preferences & Export, DemoSeeder, and PWA** (`manifest.webmanifest`, `sw.js`, `offline.html`, `Marquee`, `HitCounter`, `Inertia::defer()`).
- Added **Reports & CSV Export** (`ReportQuery`, `ReportController`, custom SVG comparison chart, `/reports`) and **Recurring Transactions** (`RecurringRule`, `recurring:run` scheduled command, `/recurring`).

## [Unreleased] - Fase 0 (Fondasi)

- Initialized `kaskuno` with Laravel 13 Svelte Starter Kit (Inertia v3, Svelte 5, Tailwind v4, Fortify, Wayfinder, PHPUnit, Pint, Larastan).
- Added user preference columns migration (`timezone`, `period_start_day`, `retro_effects`, `hide_balance`, `onboarded_at`) and `RetroEffects` enum.
- Added `Money` and `FinancialPeriod` domain helpers with unit tests, plus `SetUserTimezone` middleware.
- Configured KasKuno vintage web design tokens (`Kertas Krem` light / `CRT Malam` dark), self-hosted `VT323` & `IBM Plex Mono` woff2 fonts, and Indonesian localization (`lang/id`).
- Added core retro components (`WindowCard`, `BevelButton`, `BottomSheet`, `Toast`, `CrtOverlay`, `PixelIcon`) and mobile-first layout with 5-slot bottom navigation.
- Added `lib/format.ts` and Vitest unit tests.
