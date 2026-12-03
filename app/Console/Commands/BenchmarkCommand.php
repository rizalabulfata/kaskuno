<?php

namespace App\Console\Commands;

use App\Actions\Accounts\CreateAccount;
use App\Actions\Categories\SeedDefaultCategories;
use App\Capture\Parsers\TextTransactionParser;
use App\Enums\AccountType;
use App\Enums\CategoryType;
use App\Enums\DebtDirection;
use App\Enums\DebtKind;
use App\Enums\DebtStatus;
use App\Enums\SavingGoalStatus;
use App\Enums\TransactionType;
use App\Enums\WorkspaceRole;
use App\Enums\WorkspaceType;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Account;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Debt;
use App\Models\SavingGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMember;
use App\Queries\BudgetProgressQuery;
use App\Queries\ReportQuery;
use App\Queries\WorkspaceMemberSummaryQuery;
use App\Support\FinancialPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class BenchmarkCommand extends Command
{
    protected $signature = 'kaskuno:benchmark
        {--transactions=1500 : Number of transactions to seed in the isolated benchmark database}
        {--iterations=8 : Measured iterations per route/micro-benchmark}
        {--warmup=2 : Warmup iterations excluded from timings}
        {--json : Output machine-readable JSON}
        {--save= : Save JSON report to a file path}
        {--compare= : Compare against a saved baseline JSON file}';

    protected $description = 'Run an isolated backend & Inertia HTTP benchmark without touching the active database';

    public function handle(
        Kernel $kernel,
        CreateAccount $createAccount,
        SeedDefaultCategories $seedCategories,
        ReportQuery $reportQuery,
        BudgetProgressQuery $budgetQuery,
        WorkspaceMemberSummaryQuery $memberSummaryQuery,
        TextTransactionParser $textParser,
    ): int {
        $txCount = max(50, (int) $this->option('transactions'));
        $iterations = max(1, (int) $this->option('iterations'));
        $warmup = max(0, (int) $this->option('warmup'));

        $tempDb = tempnam(sys_get_temp_dir(), 'kaskuno-bench-');
        if ($tempDb === false) {
            $this->error('Unable to create temporary benchmark database file.');

            return self::FAILURE;
        }

        $tempSqlitePath = $tempDb.'.sqlite';
        @rename($tempDb, $tempSqlitePath);

        $originalDefault = config('database.default');
        $originalSqlitePath = config('database.connections.sqlite.database');

        try {
            config([
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => $tempSqlitePath,
            ]);
            DB::purge('sqlite');
            DB::reconnect('sqlite');

            $this->callSilent('migrate', ['--force' => true]);

            $seedStart = hrtime(true);
            [$user, $workspace] = $this->seedDataset($txCount, $createAccount, $seedCategories);
            $seedMs = round((hrtime(true) - $seedStart) / 1_000_000, 2);

            $inertiaVersion = app(HandleInertiaRequests::class)->version(Request::create('/'));

            $routeResults = [];
            $routeSpecs = [
                ['label' => 'GET / (Welcome HTML)', 'uri' => '/', 'auth' => false, 'inertia' => false, 'headers' => []],
                ['label' => 'GET /dashboard (Inertia)', 'uri' => '/dashboard', 'auth' => true, 'inertia' => true, 'headers' => []],
                [
                    'label' => 'GET /dashboard (Deferred)',
                    'uri' => '/dashboard',
                    'auth' => true,
                    'inertia' => true,
                    'headers' => [
                        'HTTP_X_INERTIA_PARTIAL_COMPONENT' => 'Dashboard',
                        'HTTP_X_INERTIA_PARTIAL_DATA' => 'budgets,debtsSummary,topSavings,memberSummary',
                    ],
                ],
                ['label' => 'GET /transactions (Inertia)', 'uri' => '/transactions', 'auth' => true, 'inertia' => true, 'headers' => []],
                ['label' => 'GET /transactions?q=Kopi', 'uri' => '/transactions?q=Kopi&type=expense', 'auth' => true, 'inertia' => true, 'headers' => []],
                ['label' => 'GET /reports (Inertia)', 'uri' => '/reports', 'auth' => true, 'inertia' => true, 'headers' => []],
                ['label' => 'GET /budgets (Inertia)', 'uri' => '/budgets', 'auth' => true, 'inertia' => true, 'headers' => []],
                ['label' => 'GET /debts (Inertia)', 'uri' => '/debts', 'auth' => true, 'inertia' => true, 'headers' => []],
                ['label' => 'GET /savings (Inertia)', 'uri' => '/savings', 'auth' => true, 'inertia' => true, 'headers' => []],
                ['label' => 'GET /workspaces (Inertia)', 'uri' => '/workspaces', 'auth' => true, 'inertia' => true, 'headers' => []],
            ];

            foreach ($routeSpecs as $spec) {
                $routeResults[] = $this->benchmarkRoute(
                    kernel: $kernel,
                    user: $user,
                    spec: $spec,
                    inertiaVersion: $inertiaVersion,
                    warmup: $warmup,
                    iterations: $iterations,
                );
            }

            // Ensure workspace context is bound for direct query/service benchmarks
            app()->instance('workspace.current', $workspace);
            $period = FinancialPeriod::forWorkspace($workspace);

            $microResults = [
                $this->benchmarkCallable('ReportQuery::forWorkspace', $warmup, $iterations, fn (): array => $reportQuery->forWorkspace($workspace, $period)),
                $this->benchmarkCallable('BudgetProgressQuery::forWorkspace', $warmup, $iterations, fn () => $budgetQuery->forWorkspace($workspace, $period)),
                $this->benchmarkCallable('WorkspaceMemberSummaryQuery', $warmup, $iterations, fn (): array => $memberSummaryQuery->forWorkspace($workspace, $period)),
                $this->benchmarkCallable('TextTransactionParser x25', $warmup, $iterations, function () use ($textParser, $workspace): int {
                    $count = 0;
                    for ($i = 0; $i < 25; $i++) {
                        $parsed = $textParser->parse('kopi susu 25rb pakai gopay', $workspace);
                        $count += count($parsed['transactions']);
                    }

                    return $count;
                }),
            ];

            $payload = [
                'timestamp' => now()->toIso8601String(),
                'php_version' => PHP_VERSION,
                'environment' => [
                    'db_driver' => 'sqlite',
                    'cache_driver' => (string) config('cache.default'),
                    'session_driver' => (string) config('session.driver'),
                    'ssr_enabled' => (bool) config('inertia.ssr.enabled'),
                ],
                'dataset' => [
                    'transactions' => $txCount,
                    'seed_ms' => $seedMs,
                    'iterations' => $iterations,
                    'warmup' => $warmup,
                ],
                'routes' => $routeResults,
                'micro' => $microResults,
            ];

            $savePath = $this->option('save');
            if (is_string($savePath) && $savePath !== '') {
                File::ensureDirectoryExists(dirname($savePath));
                File::put($savePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
            }

            $comparison = $this->buildComparison($payload);

            if ((bool) $this->option('json')) {
                $this->line((string) json_encode([
                    ...$payload,
                    'comparison' => $comparison,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::SUCCESS;
            }

            $this->renderTextReport($payload, $comparison);

            return self::SUCCESS;
        } finally {
            app()->forgetInstance('workspace.current');
            Auth::guard('web')->logout();
            DB::disconnect('sqlite');
            config([
                'database.default' => $originalDefault,
                'database.connections.sqlite.database' => $originalSqlitePath,
            ]);
            DB::purge('sqlite');
            @unlink($tempSqlitePath);
            @unlink($tempSqlitePath.'-wal');
            @unlink($tempSqlitePath.'-shm');
        }
    }

    /**
     * @return array{0: User, 1: Workspace}
     */
    private function seedDataset(
        int $txCount,
        CreateAccount $createAccount,
        SeedDefaultCategories $seedCategories,
    ): array {
        $owner = User::factory()->create([
            'name' => 'Benchmark Owner',
            'email' => 'bench-owner@example.com',
            'onboarded_at' => now(),
        ]);

        $partner = User::factory()->create([
            'name' => 'Benchmark Partner',
            'email' => 'bench-partner@example.com',
            'onboarded_at' => now(),
        ]);

        $workspace = Workspace::query()->create([
            'name' => 'Keluarga Benchmark',
            'type' => WorkspaceType::Family,
            'icon' => 'home',
            'color' => '#2F7F79',
            'currency' => 'IDR',
            'timezone' => 'Asia/Jakarta',
            'period_start_day' => 1,
            'owner_id' => $owner->id,
        ]);

        WorkspaceMember::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'role' => WorkspaceRole::Owner,
            'joined_at' => now(),
        ]);

        WorkspaceMember::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $partner->id,
            'role' => WorkspaceRole::Member,
            'invited_by' => $owner->id,
            'joined_at' => now(),
        ]);

        $owner->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();
        $partner->forceFill(['current_workspace_id' => $workspace->id])->saveQuietly();

        $seedCategories->handle($workspace, $owner);

        $accounts = [
            $createAccount->handle($owner, $workspace, ['name' => 'Tunai', 'type' => AccountType::Cash, 'initial_balance' => 1_500_000]),
            $createAccount->handle($owner, $workspace, ['name' => 'BCA Utama', 'type' => AccountType::Bank, 'initial_balance' => 15_000_000]),
            $createAccount->handle($owner, $workspace, ['name' => 'GoPay', 'type' => AccountType::Ewallet, 'initial_balance' => 750_000]),
            $createAccount->handle($owner, $workspace, ['name' => 'Mandiri Tabungan', 'type' => AccountType::Bank, 'initial_balance' => 8_000_000]),
        ];

        $expenseCategories = Category::query()
            ->inWorkspace($workspace)
            ->where('type', CategoryType::Expense->value)
            ->where('is_system', false)
            ->pluck('id')
            ->all();

        $incomeCategories = Category::query()
            ->inWorkspace($workspace)
            ->where('type', CategoryType::Income->value)
            ->where('is_system', false)
            ->pluck('id')
            ->all();

        foreach (array_slice($expenseCategories, 0, 5) as $idx => $catId) {
            Budget::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $owner->id,
                'category_id' => $catId,
                'amount' => 1_500_000 + ($idx * 250_000),
                'rollover' => $idx % 2 === 0,
            ]);
        }

        for ($i = 0; $i < 6; $i++) {
            $isInstallment = $i < 3;
            Debt::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $owner->id,
                'direction' => $i % 2 === 0 ? DebtDirection::Payable : DebtDirection::Receivable,
                'kind' => $isInstallment ? DebtKind::Paylater : DebtKind::Personal,
                'counterparty' => "Rekanan {$i}",
                'principal' => 1_200_000,
                'interest_amount' => $isInstallment ? 120_000 : 0,
                'remaining' => 900_000,
                'started_on' => now()->subDays(20)->toDateString(),
                'due_on' => now()->addDays(10 + $i)->toDateString(),
                'installment_count' => $isInstallment ? 6 : null,
                'installment_paid_count' => $isInstallment ? 1 : 0,
                'installment_amount' => $isInstallment ? 220_000 : null,
                'installment_day' => $isInstallment ? 25 : null,
                'status' => DebtStatus::Active,
            ]);
        }

        for ($i = 0; $i < 4; $i++) {
            SavingGoal::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $owner->id,
                'name' => "Dana Target {$i}",
                'target_amount' => 10_000_000,
                'current_amount' => 2_500_000 * ($i + 1),
                'target_date' => now()->addMonths(6)->toDateString(),
                'status' => SavingGoalStatus::Active,
            ]);
        }

        $notes = ['Kopi Susu Pagi', 'Makan Siang Kantor', 'Belanja Bulanan', 'Gaji Bulanan', 'Topup GoPay', 'Transport KRL'];
        $nowStr = now()->toDateTimeString();
        $today = CarbonImmutable::now('Asia/Jakarta');
        $rows = [];
        $userIds = [$owner->id, $partner->id];
        $accountIds = array_map(fn (Account $a): int => $a->id, $accounts);

        for ($i = 0; $i < $txCount; $i++) {
            $isIncome = $i % 7 === 0;
            $type = $isIncome ? TransactionType::Income->value : TransactionType::Expense->value;
            $catPool = $isIncome ? $incomeCategories : $expenseCategories;
            $rows[] = [
                'workspace_id' => $workspace->id,
                'user_id' => $userIds[$i % 2],
                'account_id' => $accountIds[$i % count($accountIds)],
                'to_account_id' => null,
                'category_id' => $catPool[$i % count($catPool)] ?? null,
                'type' => $type,
                'amount' => $isIncome ? 4_500_000 : (15_000 + (($i * 3_500) % 250_000)),
                'occurred_on' => $today->subDays($i % 90)->toDateString(),
                'note' => $notes[$i % count($notes)]." #{$i}",
                'debt_id' => null,
                'recurring_rule_id' => null,
                'is_scheduled' => false,
                'idempotency_key' => null,
                'created_at' => $nowStr,
                'updated_at' => $nowStr,
            ];

            if (count($rows) >= 250) {
                Transaction::query()->insert($rows);
                $rows = [];
            }
        }

        if ($rows !== []) {
            Transaction::query()->insert($rows);
        }

        return [$owner, $workspace];
    }

    /**
     * @param  array{label: string, uri: string, auth: bool, inertia: bool, headers: array<string, string>}  $spec
     * @return array{
     *     label: string,
     *     status: int,
     *     p50_ms: float,
     *     p95_ms: float,
     *     avg_ms: float,
     *     sql_queries: int,
     *     duplicate_sql: int,
     *     sql_ms: float,
     *     payload_kb: float
     * }
     */
    private function benchmarkRoute(
        Kernel $kernel,
        User $user,
        array $spec,
        ?string $inertiaVersion,
        int $warmup,
        int $iterations,
    ): array {
        $timings = [];
        $sqlCounts = [];
        $dupCounts = [];
        $sqlTimes = [];
        $payloadBytes = 0;
        $status = 200;

        $totalRuns = $warmup + $iterations;
        Cache::flush();

        for ($run = 0; $run < $totalRuns; $run++) {
            app()->forgetInstance('workspace.current');
            if ($spec['auth']) {
                Auth::guard('web')->setUser($user);
            } else {
                Auth::guard('web')->logout();
            }

            $server = $spec['headers'];
            if ($spec['inertia']) {
                $server['HTTP_X_INERTIA'] = 'true';
                $server['HTTP_ACCEPT'] = 'application/json';
                if ($inertiaVersion !== null) {
                    $server['HTTP_X_INERTIA_VERSION'] = $inertiaVersion;
                }
            }

            $request = Request::create($spec['uri'], 'GET', [], [], [], $server);
            if ($spec['auth']) {
                $request->setUserResolver(static fn (): User => $user);
            }

            /** @var array{result: Response, elapsed_ms: float, queries: int, duplicates: int, sql_ms: float} $sample */
            $sample = $this->measureQueries(function () use ($kernel, $request): Response {
                $response = $kernel->handle($request);
                $kernel->terminate($request, $response);

                return $response;
            });

            if ($run >= $warmup) {
                $timings[] = $sample['elapsed_ms'];
                $sqlCounts[] = $sample['queries'];
                $dupCounts[] = $sample['duplicates'];
                $sqlTimes[] = $sample['sql_ms'];
                $payloadBytes = strlen((string) $sample['result']->getContent());
                $status = $sample['result']->getStatusCode();
            }
        }

        return [
            'label' => $spec['label'],
            'status' => $status,
            'p50_ms' => $this->percentile($timings, 50),
            'p95_ms' => $this->percentile($timings, 95),
            'avg_ms' => round(array_sum($timings) / max(1, count($timings)), 2),
            'sql_queries' => (int) round(array_sum($sqlCounts) / max(1, count($sqlCounts))),
            'duplicate_sql' => (int) round(array_sum($dupCounts) / max(1, count($dupCounts))),
            'sql_ms' => round(array_sum($sqlTimes) / max(1, count($sqlTimes)), 2),
            'payload_kb' => round($payloadBytes / 1024, 2),
        ];
    }

    /**
     * @param  callable(): mixed  $fn
     * @return array{label: string, p50_ms: float, p95_ms: float, avg_ms: float, sql_queries: int, duplicate_sql: int, sql_ms: float}
     */
    private function benchmarkCallable(string $label, int $warmup, int $iterations, callable $fn): array
    {
        $timings = [];
        $sqlCounts = [];
        $dupCounts = [];
        $sqlTimes = [];

        $total = $warmup + $iterations;
        for ($i = 0; $i < $total; $i++) {
            $sample = $this->measureQueries($fn);

            if ($i >= $warmup) {
                $timings[] = $sample['elapsed_ms'];
                $sqlCounts[] = $sample['queries'];
                $dupCounts[] = $sample['duplicates'];
                $sqlTimes[] = $sample['sql_ms'];
            }
        }

        return [
            'label' => $label,
            'p50_ms' => $this->percentile($timings, 50),
            'p95_ms' => $this->percentile($timings, 95),
            'avg_ms' => round(array_sum($timings) / max(1, count($timings)), 2),
            'sql_queries' => (int) round(array_sum($sqlCounts) / max(1, count($sqlCounts))),
            'duplicate_sql' => (int) round(array_sum($dupCounts) / max(1, count($dupCounts))),
            'sql_ms' => round(array_sum($sqlTimes) / max(1, count($sqlTimes)), 2),
        ];
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $fn
     * @return array{result: TReturn, elapsed_ms: float, queries: int, duplicates: int, sql_ms: float}
     */
    private function measureQueries(callable $fn): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $start = hrtime(true);
        try {
            $result = $fn();
        } finally {
            $queries = DB::getQueryLog();
            DB::flushQueryLog();
            DB::disableQueryLog();
        }
        $elapsedMs = (hrtime(true) - $start) / 1_000_000;

        $freq = [];
        $dups = 0;
        $sqlMs = 0.0;
        foreach ($queries as $q) {
            $sqlMs += (float) ($q['time'] ?? 0.0);
            $sql = (string) $q['query'];
            $freq[$sql] = ($freq[$sql] ?? 0) + 1;
            if ($freq[$sql] > 1) {
                $dups++;
            }
        }

        return [
            'result' => $result,
            'elapsed_ms' => $elapsedMs,
            'queries' => count($queries),
            'duplicates' => $dups,
            'sql_ms' => $sqlMs,
        ];
    }

    /**
     * @param  list<float>  $values
     */
    private function percentile(array $values, int $pct): float
    {
        if ($values === []) {
            return 0.0;
        }
        sort($values);
        $index = (int) ceil(($pct / 100) * count($values)) - 1;
        $index = max(0, min(count($values) - 1, $index));

        return round($values[$index], 2);
    }

    /**
     * @param  array<string, mixed>  $current
     * @return list<array{label: string, p50_delta_ms: float, sql_delta: int, payload_delta_kb: float}>|null
     */
    private function buildComparison(array $current): ?array
    {
        $comparePath = $this->option('compare');
        if (! is_string($comparePath) || $comparePath === '' || ! File::exists($comparePath)) {
            return null;
        }

        $decoded = json_decode((string) File::get($comparePath), true);
        if (! is_array($decoded) || ! isset($decoded['routes']) || ! is_array($decoded['routes'])) {
            return null;
        }

        $baselineByLabel = [];
        foreach ($decoded['routes'] as $row) {
            if (is_array($row) && isset($row['label'])) {
                $baselineByLabel[(string) $row['label']] = $row;
            }
        }

        $deltas = [];
        /** @var list<array{label: string, p50_ms: float, sql_queries: int, payload_kb: float}> $routes */
        $routes = $current['routes'];
        foreach ($routes as $row) {
            $base = $baselineByLabel[$row['label']] ?? null;
            if (! is_array($base)) {
                continue;
            }
            $deltas[] = [
                'label' => $row['label'],
                'p50_delta_ms' => round($row['p50_ms'] - (float) ($base['p50_ms'] ?? 0), 2),
                'sql_delta' => $row['sql_queries'] - (int) ($base['sql_queries'] ?? 0),
                'payload_delta_kb' => round($row['payload_kb'] - (float) ($base['payload_kb'] ?? 0), 2),
            ];
        }

        return $deltas;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array{label: string, p50_delta_ms: float, sql_delta: int, payload_delta_kb: float}>|null  $comparison
     */
    private function renderTextReport(array $payload, ?array $comparison): void
    {
        /** @var array{transactions: int, seed_ms: float, iterations: int, warmup: int} $dataset */
        $dataset = $payload['dataset'];
        $this->info("=== KasKuno Backend Benchmark (isolated SQLite, {$dataset['transactions']} tx, seed {$dataset['seed_ms']} ms) ===");

        /** @var list<array{label: string, status: int, p50_ms: float, p95_ms: float, sql_queries: int, duplicate_sql: int, sql_ms: float, payload_kb: float}> $routes */
        $routes = $payload['routes'];
        $this->table(
            ['Route', 'Status', 'p50 (ms)', 'p95 (ms)', 'SQL', 'Dup SQL', 'SQL (ms)', 'Payload (KB)'],
            array_map(fn (array $r): array => [
                $r['label'],
                (string) $r['status'],
                number_format($r['p50_ms'], 2),
                number_format($r['p95_ms'], 2),
                (string) $r['sql_queries'],
                (string) $r['duplicate_sql'],
                number_format($r['sql_ms'], 2),
                number_format($r['payload_kb'], 2),
            ], $routes),
        );

        /** @var list<array{label: string, p50_ms: float, p95_ms: float, sql_queries: int, duplicate_sql: int, sql_ms: float}> $micro */
        $micro = $payload['micro'];
        $this->table(
            ['Micro-Benchmark', 'p50 (ms)', 'p95 (ms)', 'SQL', 'Dup SQL', 'SQL (ms)'],
            array_map(fn (array $m): array => [
                $m['label'],
                number_format($m['p50_ms'], 2),
                number_format($m['p95_ms'], 2),
                (string) $m['sql_queries'],
                (string) $m['duplicate_sql'],
                number_format($m['sql_ms'], 2),
            ], $micro),
        );

        if ($comparison !== null && $comparison !== []) {
            $this->info('Comparison vs Baseline:');
            $this->table(
                ['Route', 'p50 delta (ms)', 'SQL delta', 'Payload delta (KB)'],
                array_map(fn (array $c): array => [
                    $c['label'],
                    ($c['p50_delta_ms'] > 0 ? '+' : '').number_format($c['p50_delta_ms'], 2),
                    ($c['sql_delta'] > 0 ? '+' : '').(string) $c['sql_delta'],
                    ($c['payload_delta_kb'] > 0 ? '+' : '').number_format($c['payload_delta_kb'], 2),
                ], $comparison),
            );
        }
    }
}
