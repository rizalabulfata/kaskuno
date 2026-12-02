<?php

namespace Tests\Feature\Architecture;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * Architecture guard (WS-22a / WS-22): verifies that every controller query on
 * workspace-owned models is explicitly scoped by `workspace_id` / `inWorkspace()`.
 *
 * To register a new workspace-owned model, add its class basename to
 * WORKSPACE_OWNED_MODELS below.
 */
class WorkspaceScopingTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private const WORKSPACE_OWNED_MODELS = [
        'Account',
        'Category',
        'Transaction',
        'Budget',
        'Debt',
        'SavingGoal',
        'RecurringRule',
    ];

    public function test_controller_queries_on_workspace_owned_models_are_scoped(): void
    {
        $usesWorkspaceScoping = Schema::hasColumn('accounts', 'workspace_id');
        $controllersDir = app_path('Http/Controllers');
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($controllersDir));

        $modelsPattern = implode('|', self::WORKSPACE_OWNED_MODELS);
        $violations = [];

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if ($contents === false) {
                continue;
            }

            $lines = explode("\n", $contents);
            $relativePath = str_replace(base_path().'/', '', $file->getPathname());

            foreach ($lines as $index => $line) {
                if (! preg_match('/\b('.$modelsPattern.')::query\(\)/', $line)) {
                    continue;
                }

                $statement = $this->collectStatement($lines, $index);

                // Single-record lookup validated by a FormRequest (e.g. CategoryController::merge).
                if (str_contains($statement, '->findOrFail($request->integer(')) {
                    continue;
                }

                $isScoped = $usesWorkspaceScoping
                    ? (str_contains($statement, 'workspace_id') || str_contains($statement, 'inWorkspace('))
                    : str_contains($statement, 'user_id');

                if (! $isScoped) {
                    $lineNumber = $index + 1;
                    $violations[] = "{$relativePath}:{$lineNumber} missing ".($usesWorkspaceScoping ? 'workspace_id/inWorkspace()' : 'user_id').' scope';
                }
            }
        }

        $this->assertSame([], $violations, "Unscoped controller queries detected:\n".implode("\n", $violations));
    }

    /**
     * @param  list<string>  $lines
     */
    private function collectStatement(array $lines, int $startIndex): string
    {
        $buffer = [];
        $maxLine = min(count($lines) - 1, $startIndex + 15);

        for ($i = $startIndex; $i <= $maxLine; $i++) {
            $buffer[] = $lines[$i];
            if (str_contains($lines[$i], ';')) {
                break;
            }
        }

        return implode("\n", $buffer);
    }
}
