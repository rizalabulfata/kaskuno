<?php

namespace Tests\Unit\Capture;

use App\Capture\Ocr\ReceiptTextParser;
use PHPUnit\Framework\TestCase;

class ReceiptTextParserTest extends TestCase
{
    public function test_parses_indonesian_receipt_text_fixtures_above_accuracy_gate(): void
    {
        $dir = dirname(__DIR__, 2).'/Fixtures/capture/ocr';
        $expectedRaw = file_get_contents("{$dir}/expected.json");
        $this->assertNotFalse($expectedRaw);

        /** @var array<string, int> $expected */
        $expected = json_decode($expectedRaw, true, 512, JSON_THROW_ON_ERROR);
        $this->assertGreaterThanOrEqual(15, count($expected));

        $parser = new ReceiptTextParser;
        $matched = 0;

        foreach ($expected as $filename => $expectedTotal) {
            $text = file_get_contents("{$dir}/{$filename}");
            $this->assertNotFalse($text, "Missing fixture {$filename}");

            $data = $parser->parse($text);
            if ($data->total === $expectedTotal) {
                $matched++;
            }
        }

        $accuracy = ($matched / count($expected)) * 100;
        $this->assertGreaterThanOrEqual(
            90.0,
            $accuracy,
            sprintf('OCR heuristic accuracy %.1f%% (%d/%d) is below 90%% gate.', $accuracy, $matched, count($expected)),
        );
    }
}
