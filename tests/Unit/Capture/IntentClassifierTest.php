<?php

namespace Tests\Unit\Capture;

use App\Capture\Parsers\IntentClassifier;
use PHPUnit\Framework\TestCase;

class IntentClassifierTest extends TestCase
{
    public function test_classifies_all_intent_fixtures(): void
    {
        $raw = file_get_contents(base_path('tests/Fixtures/capture/intents.json'));
        $this->assertNotFalse($raw);

        /** @var list<array{input: string, expected: string}> $cases */
        $cases = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $this->assertGreaterThanOrEqual(40, count($cases));

        $classifier = new IntentClassifier;
        foreach ($cases as $case) {
            $this->assertSame(
                $case['expected'],
                $classifier->classify($case['input']),
                "Failed for input: {$case['input']}",
            );
        }
    }
}
