<?php

namespace Tests\Unit\Capture;

use App\Actions\Categories\SeedDefaultCategories;
use App\Capture\Parsers\TextTransactionParser;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class TextTransactionParserTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_golden_text_cases_meet_accuracy_threshold(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        Account::factory()->for($workspace)->for($user)->create(['name' => 'BCA']);
        Account::factory()->for($workspace)->for($user)->create(['name' => 'GoPay']);
        app(SeedDefaultCategories::class)->handle($workspace, $user);

        $categoriesById = Category::query()
            ->inWorkspace($workspace)
            ->get(['id', 'name'])
            ->keyBy('id');

        $raw = file_get_contents(base_path('tests/Fixtures/capture/text_cases.json'));
        $this->assertNotFalse($raw);

        /** @var list<array{input: string, type: string, amount: int, category: string}> $cases */
        $cases = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $this->assertGreaterThanOrEqual(100, count($cases));

        $parser = app(TextTransactionParser::class);
        $categoryMatches = 0;

        foreach ($cases as $case) {
            $result = $parser->parse($case['input'], $workspace);
            $this->assertCount(1, $result['transactions'], "Failed to parse: {$case['input']}");

            $tx = $result['transactions'][0];
            $this->assertSame($case['type'], $tx->type, "Type mismatch for: {$case['input']}");
            $this->assertSame($case['amount'], $tx->amount, "Amount mismatch for: {$case['input']}");

            $guessedName = $tx->categoryId !== null ? ($categoriesById->get($tx->categoryId)?->name ?? '') : '';
            if ($guessedName === $case['category']) {
                $categoryMatches++;
            }
        }

        $accuracy = ($categoryMatches / count($cases)) * 100;
        $this->assertGreaterThanOrEqual(
            90.0,
            $accuracy,
            sprintf('Category accuracy %.1f%% (%d/%d) is below 90%% gate.', $accuracy, $categoryMatches, count($cases)),
        );
    }
}
