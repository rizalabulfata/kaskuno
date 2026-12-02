<?php

namespace Tests\Unit\Capture;

use App\Actions\Categories\SeedDefaultCategories;
use App\Capture\Parsers\CategoryGuesser;
use App\Enums\CategoryType;
use App\Models\CaptureLearning;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesWorkspaces;
use Tests\TestCase;

class CategoryGuesserTest extends TestCase
{
    use CreatesWorkspaces;
    use RefreshDatabase;

    public function test_learned_mapping_beats_dictionary_and_skips_archived_categories(): void
    {
        $user = User::factory()->create();
        $workspace = $this->workspaceFor($user);
        app(SeedDefaultCategories::class)->handle($workspace, $user);

        $makan = Category::query()->inWorkspace($workspace)->where('name', 'Makan & Minum')->firstOrFail();
        $hiburan = Category::query()->inWorkspace($workspace)->where('name', 'Hiburan')->firstOrFail();

        $guesser = new CategoryGuesser;
        $dictResult = $guesser->guess($workspace, 'expense', 'kopi susu');
        $this->assertSame($makan->id, $dictResult['category_id']);

        // Learn that "kopi" maps to Hiburan in this workspace
        CaptureLearning::query()->create([
            'workspace_id' => $workspace->id,
            'token' => 'kopi',
            'category_id' => $hiburan->id,
            'hits' => 3,
            'last_used_at' => now(),
        ]);

        $learnedResult = $guesser->guess($workspace, 'expense', 'kopi susu');
        $this->assertSame($hiburan->id, $learnedResult['category_id']);

        // Archiving Hiburan causes guesser to ignore it cleanly
        $hiburan->forceFill(['archived_at' => now()])->save();
        $afterArchive = $guesser->guess($workspace, 'expense', 'kopi susu');
        $this->assertSame($makan->id, $afterArchive['category_id']);
        $this->assertNotContains($hiburan->id, $afterArchive['candidates']);

        // Archived dictionary category never returned
        $makan->forceFill(['archived_at' => now()])->save();
        $lainnya = Category::query()
            ->inWorkspace($workspace)
            ->where('type', CategoryType::Expense->value)
            ->where('name', 'Lainnya')
            ->firstOrFail();
        $fallbackResult = $guesser->guess($workspace, 'expense', 'kopi susu');
        $this->assertSame($lainnya->id, $fallbackResult['category_id']);
    }
}
