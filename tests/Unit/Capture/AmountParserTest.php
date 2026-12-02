<?php

namespace Tests\Unit\Capture;

use App\Capture\Parsers\AmountParser;
use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Rule table for AmountParser:
 * - "25rb" / "25 ribu" / "25k" => 25_000
 * - "1,5jt" / "1.5jt" / "1,5 juta" => 1_500_000
 * - "2jt500rb" => 2_500_000; "2jt500" (3 digits after jt) => 2_500_000
 * - "Rp25.000" / "25.000,-" / "25000" => 25_000
 * - "500 perak" => 500
 * - Invalid / <= 0 / > Money::MAX_AMOUNT => null
 */
class AmountParserTest extends TestCase
{
    #[DataProvider('amountProvider')]
    public function test_parses_indonesian_amounts(string $input, ?int $expected): void
    {
        $parser = new AmountParser;

        $this->assertSame($expected, $parser->parse($input));
    }

    /**
     * @return array<string, array{0: string, 1: int|null}>
     */
    public static function amountProvider(): array
    {
        return [
            'kopi 20rb' => ['kopi 20rb', 20_000],
            '25rb' => ['25rb', 25_000],
            '25 ribu' => ['25 ribu', 25_000],
            '25k' => ['25k', 25_000],
            '1,5jt' => ['1,5jt', 1_500_000],
            '1.5jt' => ['1.5jt', 1_500_000],
            '1,5 juta' => ['1,5 juta', 1_500_000],
            '2jt500rb' => ['2jt500rb', 2_500_000],
            '2jt500' => ['2jt500', 2_500_000],
            '1jt25rb' => ['1jt25rb', 1_025_000],
            '1jt250' => ['1jt250', 1_250_000],
            'Rp25.000' => ['Rp25.000', 25_000],
            'Rp 25.000' => ['Rp 25.000', 25_000],
            'Rp. 150.000' => ['Rp. 150.000', 150_000],
            '25.000,-' => ['25.000,-', 25_000],
            '25000' => ['25000', 25_000],
            '1 juta' => ['1 juta', 1_000_000],
            '500 perak' => ['500 perak', 500],
            '2,5rb' => ['2,5rb', 2_500],
            '100k' => ['transfer 100k', 100_000],
            '350rb' => ['bensin 350rb', 350_000],
            '7jt' => ['gaji 7jt', 7_000_000],
            '12,5jt' => ['bonus 12,5jt', 12_500_000],
            '1.250.000' => ['cicilan 1.250.000', 1_250_000],
            'rp 1.000' => ['parkir rp 1.000', 1_000],
            '15.5rb' => ['snack 15.5rb', 15_500],
            '0,5jt' => ['0,5jt', 500_000],
            '3jt' => ['kos 3jt', 3_000_000],
            '45 ribu' => ['warteg 45 ribu', 45_000],
            '12k' => ['teh manis 12k', 12_000],
            '999' => ['permen 999', 999],
            '2000' => ['parkir 2000', 2_000],
            '5000' => ['es teh 5000', 5_000],
            '150000' => ['belanja 150000', 150_000],
            'Rp 10.500,-' => ['Rp 10.500,-', 10_500],
            'plus 500rb' => ['+500rb bonus', 500_000],
            'uppercase RB' => ['KOPI 25RB', 25_000],
            'uppercase JT' => ['GAJI 8JT', 8_000_000],
            'uppercase K' => ['BAKSO 18K', 18_000],
            '2jt750rb' => ['sewa 2jt750rb', 2_750_000],
            '10jt500' => ['dp 10jt500', 10_500_000],
            '50.000' => ['listrik 50.000', 50_000],
            '200.000' => ['pulsa 200.000', 200_000],
            '3.500.000' => ['sewa 3.500.000', 3_500_000],
            'empty' => ['', null],
            'whitespace' => ['   ', null],
            'no number' => ['makan siang enak', null],
            'zero' => ['0', null],
            'zero rb' => ['0rb', null],
            'overflow' => [(string) (Money::MAX_AMOUNT + 1), null],
            'overflow jt' => ['99999999jt', null],
            'date only' => ['tgl 12', null],
        ];
    }
}
