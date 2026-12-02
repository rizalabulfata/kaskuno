<?php

namespace App\Capture\Parsers;

use App\Enums\CategoryType;
use App\Models\CaptureLearning;
use App\Models\Category;
use App\Models\Workspace;

final class CategoryGuesser
{
    /** @var array<string, array<string, list<string>>>|null */
    private static ?array $dictionary = null;

    /**
     * Guess the best category for a workspace from note/merchant tokens.
     *
     * @return array{category_id: int|null, confidence: int, candidates: list<int>}
     */
    public function guess(Workspace $workspace, string $type, string $text): array
    {
        if ($type === 'transfer') {
            return ['category_id' => null, 'confidence' => 100, 'candidates' => []];
        }

        $catType = $type === 'income' ? CategoryType::Income : CategoryType::Expense;
        $categories = Category::query()
            ->inWorkspace($workspace)
            ->where('type', $catType->value)
            ->where('is_system', false)
            ->active()
            ->orderBy('sort_order')
            ->get(['id', 'name']);

        if ($categories->isEmpty()) {
            return ['category_id' => null, 'confidence' => 0, 'candidates' => []];
        }

        $byId = $categories->keyBy('id');
        $byLowerName = $categories->keyBy(fn (Category $c): string => mb_strtolower($c->name));
        $tokens = $this->tokenize($text);
        $scores = [];

        // Tier 1: Learned workspace mappings
        if ($tokens !== []) {
            $learnings = CaptureLearning::query()
                ->where('workspace_id', $workspace->id)
                ->whereIn('token', $tokens)
                ->orderByDesc('hits')
                ->orderByDesc('last_used_at')
                ->get(['category_id', 'hits']);

            foreach ($learnings as $learning) {
                if ($byId->has($learning->category_id)) {
                    $scores[$learning->category_id] = ($scores[$learning->category_id] ?? 0) + 100 + min(50, $learning->hits * 5);
                }
            }
        }

        if ($scores !== []) {
            arsort($scores);
            $candidates = array_slice(array_keys($scores), 0, 3);

            return [
                'category_id' => $candidates[0],
                'confidence' => 95,
                'candidates' => $candidates,
            ];
        }

        // Tier 2: Static Indonesian keyword dictionary matched against workspace categories
        $dict = $this->dictionary()[$catType->value] ?? [];
        $normalizedText = mb_strtolower($text);

        foreach ($dict as $categoryName => $keywords) {
            /** @var Category|null $matchedCategory */
            $matchedCategory = $byLowerName->get(mb_strtolower($categoryName));
            if ($matchedCategory === null) {
                continue;
            }

            foreach ($keywords as $keyword) {
                $pattern = '/\b'.preg_quote($keyword, '/').'\b/u';
                if (preg_match($pattern, $normalizedText) === 1) {
                    $scores[$matchedCategory->id] = ($scores[$matchedCategory->id] ?? 0) + 30;
                }
            }
        }

        if ($scores !== []) {
            arsort($scores);
            $candidates = array_slice(array_keys($scores), 0, 3);

            return [
                'category_id' => $candidates[0],
                'confidence' => 80,
                'candidates' => $candidates,
            ];
        }

        // Tier 3: Fallback to "Lainnya" or first active category
        /** @var Category|null $fallback */
        $fallback = $byLowerName->get('lainnya') ?? $categories->first();

        return [
            'category_id' => $fallback?->id,
            'confidence' => 25,
            'candidates' => $fallback !== null ? [$fallback->id] : [],
        ];
    }

    /**
     * @return list<string>
     */
    public function tokenize(string $text): array
    {
        $clean = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', mb_strtolower($text)) ?? '';
        $parts = preg_split('/\s+/', trim($clean)) ?: [];

        $stopWords = ['di', 'ke', 'dari', 'dan', 'atau', 'untuk', 'buat', 'yang', 'pakai', 'via', 'rp'];
        $tokens = [];
        foreach ($parts as $part) {
            if (mb_strlen($part) >= 2 && ! is_numeric($part) && ! in_array($part, $stopWords, true)) {
                $tokens[] = mb_substr($part, 0, 64);
            }
        }

        return array_values(array_unique($tokens));
    }

    /**
     * @return array<string, array<string, list<string>>>
     */
    private function dictionary(): array
    {
        if (self::$dictionary === null) {
            /** @var array<string, array<string, list<string>>> $loaded */
            $loaded = require resource_path('capture/keywords.id.php');
            self::$dictionary = $loaded;
        }

        return self::$dictionary;
    }
}
