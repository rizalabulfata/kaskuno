# Changelog

All notable changes to KasKuno will be documented in this file.

## [Unreleased] - Debt Installments (PayLater, Kredit, Cicilan)

- Added `DebtKind` enum (`personal`, `paylater`, `credit_card`, `installment`, `loan`, `mortgage`, `other`) and `debts` columns (`kind`, `interest_amount`, `installment_paid_count`, `installment_day`).
- Updated `CreateDebt`, `PayDebt`, `SettleDebt`, `StoreDebtRequest`, and `DebtController` to calculate total obligation & interest, auto-advance monthly due dates, label installment payments (`Cicilan ke-X/Y`), and generate upcoming installment schedules.
- Updated `debts/Index.svelte` and `debts/Show.svelte` with PayLater/Kredit kind selector, quick tenor chips (`3x`/`6x`/`12x`/`24x`), monthly installment preview & summary, progress bars, quick 1-installment payment button, and upcoming schedule card.

## [Unreleased] - v2 M7 (P1 Polish: Heuristic OCR, Shortcuts, Print CSS, P1 Themes)

- Added `ReceiptTextParser` heuristic OCR parser with 15 Indonesian receipt/transfer fixtures and `ReceiptTextParserTest` (≥90% total-accuracy gate) (`CH-33`).
- Added global keyboard shortcuts (`resources/js/lib/shortcuts.svelte.ts` + `shortcuts.test.ts` + `?` Indonesian help sheet in `AppShell.svelte`) and A4 `@media print` rules (`UI-15`, `UI-20`).
- Added 4 P1 themes (`graphite`, `synthwave`, `riso`, `midcentury`) across `ThemeId`, `registry.ts`, and `resources/css/themes/*.css`, all passing WCAG AA contrast & ≤2 KB gz budget (`THM-24..27`).

## [Unreleased] - v2 M6 (OCR, Web Inbox & Security)

- Added `AttachmentStorage` (MIME sniff, EXIF/GPS strip via GD, 1600px downscale, 320px thumbnail, SHA-256, private `local` disk) and signed `AttachmentController` (`Cache-Control: private`, viewer delete blocked), plus `attachments:prune` and `inbound-messages:prune` daily schedules (`CH-30`, `CH-37`).
- Added `ReceiptExtractor` contract, `ReceiptExtractorManager`, `FakeReceiptExtractor`, `VisionLlmReceiptExtractor` (`resources/capture/prompts/receipt.id.txt`), `capture_usage` daily OCR quotas (`OcrQuotaService`), and `ProcessReceiptImage` job wired to `MessageRouter` (`CH-31`, `CH-32`, `CH-35`, `CH-36`).
- Added Web Capture surfaces: `/inbox` (`InboxController`, `inbox/Index.svelte`, `pendingInboxCount` nav badge), QuickAdd **Tempel Teks** & **Scan Struk** (`CaptureController`, `ChunkyProgress`), transaction detail source/OCR badge + receipt thumbnail + delete action, and `Channels.svelte` test message + "Riwayat Bot" + UU PDP privacy note (`CH-38`, `CH-39`, `CH-41`, `CH-42`).
- Added `capture:doctor` health command, `CaptureSecurityTest`, `CaptureE2eTest`, `OcrAndWebCaptureTest`, and `docs/CAPTURE.md` (`CH-44`, `CH-49`, `CH-50`, `CH-51`).

## [Unreleased] - v2 M5 (Chat Capture Core: Telegram & WhatsApp)

- Added `config/capture.php`, extended `config/services.php` & `.env.example`, and added `lang/id/capture.php` (`CH-01`).
- Added capture enums (`ChannelProvider`, `InboundMessageType`, `InboundMessageStatus`, `DraftStatus`, `DraftSource`), migrations (`channel_identities`, `channel_link_codes`, `inbound_messages`, `attachments`, `capture_drafts`, `capture_learnings`), models, and factories (`CH-02..05`).
- Built channel-agnostic DTOs, `ChatChannel` contract, `ChannelManager`, `TelegramChannel` (+ `telegram:set-webhook`, `telegram:delete-webhook`, `telegram:set-commands`), and `WhatsAppChannel` (`CH-06..09`).
- Registered CSRF-exempt, rate-limited `routes/webhooks.php` and single-action `TelegramWebhookController` & `WhatsAppWebhookController` (`CH-10..11`).
- Added account linking (`CreateLinkCode`, `LinkChannelIdentity`, `ChannelLinkController`, `settings/Channels.svelte`), unknown sender rate-limited onboarding, `ProcessInboundMessage`, `MessageRouter`, 11 Indonesian bot commands, and `DraftCardPresenter` (`CH-12..16`).
- Built deterministic Indonesian parsers (`AmountParser`, `DateParser`, `IntentClassifier`, `CategoryGuesser` + `resources/capture/keywords.id.php`, `AccountGuesser`, `TextTransactionParser`) with ≥90% accuracy on 100 golden sentences (`CH-17..22`).
- Added `CreateDraft`, `ConfirmDraft`, `RejectDraft`, `ExpireDrafts` (+ hourly `capture:expire-drafts`), `DetectDuplicateTransaction`, `TextCaptureHandler`, `CallbackHandler` (paginated category/account/workspace editors), `ReplyStateHandler`, auto-save & undo (`CH-23..29`).

## [Unreleased] - v2 M4 (Responsive Web / Desktop UI)

- Recorded responsive breakpoint & layout contract in `docs/DECISIONS.md` (ADR A11) and `docs/LAYOUT.md` (`UI-01`).
- Added single-source `resources/js/lib/navigation.ts` (+ `navigation.test.ts`), `AppShell.svelte`, and `SidebarNav.svelte` (64px tablet icon rail, 240px collapsible desktop sidebar, theme quick-switch, skip link, semantic landmarks) (`UI-02`, `UI-03`, `UI-04`, `UI-06`, `UI-24`, `THM-41`).
- Upgraded `BottomSheet.svelte` to a responsive sheet/420px right drawer with focus trap, initial focus, focus restore, `aria-labelledby`, scroll lock, and `Esc` close (`UI-07`).
- Updated `Dashboard.svelte` to 12-column desktop grid (`UI-08`) and added `TransactionsTable.svelte` with server-side `sort=date|amount` & `dir` in `TransactionController` (`UI-09`, `TransactionSortTest`).
- Added desktop fine-pointer formatted amount input with `Ctrl/⌘+Enter` save & new in `TransactionForm.svelte` (`UI-12`).
- Updated Accounts, Categories, Budgets, Debts, Savings, Recurring, and Reports to multi-column responsive grids with keyboard-accessible report chart bars (`UI-13a…g`, `UI-14`).
- Restyled `settings/Layout.svelte` with Indonesian navigation and theme tokens, added `@media (hover: hover)` guards, and added `scripts/check-bundle-budget.mjs` (`UI-17`, `UI-18`, `UI-22`).

## [Unreleased] - v2 M3 (Theme Engine & P0 Themes)

- Added `ThemeId` enum, `users.theme` migration, `PreferencesController` validation, and `resources/js/themes/registry.ts` (`THM-01`, `THM-02`).
- Extracted vintage tokens into `resources/css/themes/vintage.css` and added P0 themes `ledger.css`, `phosphor.css`, and `desktop95.css` plus `@utility` classes (`frame`, `elevate`, `elevate-sm`, `bevel`, `radius-theme`, `font-display`, `titlebar`) (`THM-03`, `THM-04`, `THM-20..23`).
- Added FOUC-free SSR `data-theme` & `meta[name="theme-color"]` handling in `HandleAppearance` and `app.blade.php`, plus reactive `setTheme()` in `lib/theme.svelte.ts` (`THM-05`, `THM-06`).
- Refactored core retro components (`WindowCard`, `BevelButton`, `ChunkyProgress`, `Marquee`, `PixelIcon`, `CrtOverlay`) and `reports/Index.svelte` SVG fills to consume semantic tokens (`THM-10`, `THM-11`).
- Built Indonesian Theme Gallery in `settings/Appearance.svelte` with `ThemePreview.svelte`, keyboard navigation, Undo toast, and local-only `/dev/theme-lab` (`THM-40`, `THM-50`).
- Added `resources/js/themes/contrast.test.ts` (enum parity, required tokens, ≤ 2 KB gz budget, WCAG AA contrast) and `docs/THEMING.md` (`THM-07`, `THM-42`, `THM-43`, `THM-48`, `THM-49`).

## [Unreleased] - v2 M2 (Workspace Management)

- Added `config/workspaces.php`, `lang/id/workspace.php`, `lang/id/activity.php`, `workspace_invitations` & `activity_logs` tables, and `WorkspaceInvitation` / `ActivityLog` models (`WS-23`, `WS-28`, `WS-32`).
- Added workspace CRUD, switch, archive/restore, and owner-only delete with name confirmation (`WorkspaceController`, `workspaces/Index.svelte`, `workspaces/Settings.svelte`) plus Indonesian templates (`FamilyTemplate`, `GroupTemplate`, `EventTemplate`, `OtherTemplate`) (`WS-23`, `WS-24`, `WS-25`, `WS-26`).
- Added `WorkspaceSwitcher.svelte` in header, member management (`WorkspaceMemberController`, `workspaces/Members.svelte`), SHA-256 hashed invitation links + public `Join.svelte` flow with `throttle:join` (`WS-25`, `WS-27`, `WS-28`, `WS-29`).
- Added `lib/workspace.ts` (`can`, `isMultiMember`, `userInitials`, `userChipTone`), creator attribution & `created_by` filter on `/transactions`, permission-aware FAB/edit controls, `LogActivity` + `activity:prune` + `workspaces/Activity.svelte`, `WorkspaceMemberSummaryQuery` + Dashboard "Kontribusi" card, and `ProfileController::destroy` multi-member owner guard (`WS-30`, `WS-31`, `WS-32`, `WS-33`, `WS-34`).

## [Unreleased] - v2 M1 (Workspace Core Complete: Budgets, Debts, Savings, Recurring, Reports, Isolation)

- Migrated **Budgets** (`BudgetPolicy`, `UpsertBudget`, `BudgetProgressQuery::forWorkspace()`, `StoreBudgetRequest`, `BudgetController`) to workspace scoping (`WS-16`).
- Migrated **Debts** (`DebtPolicy` with member `pay` vs admin+ `create`/`settle`, `CreateDebt`, `StoreDebtRequest`, `PayDebtRequest`, `DebtController`) to workspace scoping (`WS-17`).
- Migrated **Savings** (`SavingGoalPolicy` with member `recordEntry` vs admin+ `create`/`delete`, `CreateSavingGoal`, `RecordSavingEntry`, `StoreSavingEntryRequest`, `SavingGoalController`) to workspace scoping (`WS-18`).
- Migrated **Recurring Rules** (`RecurringRulePolicy`, `RecurringController`) to workspace scoping (`WS-19`).
- Migrated **Dashboard**, **Reports** (`ReportQuery::forWorkspace()`, `ReportController`), **Settings Export** (`PreferencesController::export` restricted to admin+), and Inertia `quickAdd` props to `Workspace::current()` (`WS-20`).
- Added comprehensive cross-tenant [WorkspaceIsolationTest.php](file:///large-file/Developer/PHP/Laravel/kaskuno/tests/Feature/WorkspaceIsolationTest.php) and removed the `MIGRATED_CONTROLLERS` allowlist from `WorkspaceScopingTest` (`WS-22`).

## [Unreleased] - v2 M1 (Workspace Core Modules: Accounts, Categories, Transactions, Reconcile)

- Migrated **Accounts** (`AccountPolicy`, `CreateAccount`, `DeleteAccount`, `AccountController`) to explicit workspace scoping and role permissions (`WS-13`).
- Migrated **Categories** (`CategoryPolicy`, `SeedDefaultCategories`, `CreateCategory`, `MergeCategory`, `DeleteCategory`, category Form Requests, `CategoryController`) to explicit workspace scoping (`WS-14`).
- Migrated **Transactions** (`TransactionPolicy`, `CreateTransaction`, `UpdateTransaction`, `DeleteTransaction`, transaction Form Requests, `TransactionController` with `created_by` filter & creator eager-load) to explicit workspace scoping and own-vs-others rules (`WS-15`).
- Added `--workspace=` option to `accounts:reconcile` (keeping `--user=` as personal workspace alias) and updated callers in `OnboardingController`, `CreateDebt`, `PayDebt`, `ProcessRecurringRulesCommand`, and `DemoSeeder` (`WS-21`).

## [Unreleased] - v2 M1 (Workspace Foundations)

- Added `workspaces`, `workspace_members`, and `users.current_workspace_id` schema with `WorkspaceType` and `WorkspaceRole` enums (`WS-01`, `WS-02`, `WS-03`).
- Added `Workspace` and `WorkspaceMember` models, `User` workspace relations, factories, and `CreatesWorkspaces` test helpers (`WS-04`).
- Added `workspace_id` to all 7 domain tables, `workspaces:backfill` command + migration, NOT NULL + re-keyed unique constraints, nullable `user_id` (`nullOnDelete`), and `BelongsToWorkspace` trait (`WS-05`, `WS-06`, `WS-07`).
- Added `CreatePersonalWorkspace` + `UserObserver` auto-provisioning on user creation (`WS-08`) and `FinancialPeriod::forWorkspace()` (`WS-09`).
- Added `SetCurrentWorkspace` middleware, `Workspace::current()`, minimal Inertia `workspace` / `workspaces` shared props, and TypeScript workspace types (`WS-10`).
- Added `WorkspacePermission`, `ChecksWorkspace`, `WorkspacePolicy` permission matrix, and unit/feature test coverage (`WS-11`, `WS-12`).

## [Unreleased] - v2 M0 (Prep & Fixes)

- Added PRD v2 Architecture Decisions (`A1–A10`) to `docs/DECISIONS.md` and scaffolded `tests/Concerns/CreatesWorkspaces.php` (`WS-00`).
- Added controller tenant-scoping architecture guard in `tests/Feature/Architecture/WorkspaceScopingTest.php` (`WS-22a`).
- Applied saved `users.retro_effects` on initial boot & Inertia navigations, and synced Dashboard `hide_balance` with `PUT /settings/preferences` (`THM-08`).
- Unified toast notifications on the retro toast system with a max-3 queue, desktop bottom-right positioning, and `assertive`/`polite` live regions; removed `svelte-sonner` `Toaster` (`UI-19`).
- Removed unused starter-kit layout/navigation components and unused `components/ui/*` primitives (`UI-05`).
- Extracted shared `TransactionForm.svelte` and added **Ubah** and **Duplikat** actions to the `/transactions` detail sheet (`UI-11`).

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
