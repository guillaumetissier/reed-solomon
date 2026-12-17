<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests;

use Guillaumetissier\ReedSolomon\DecodedCodeword;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DecodedCodewordTest extends TestCase
{
    /**
     * @param list<int> $codeword
     * @param list<int> $errorPositions
     * @param list<int> $expectedData
     * @param list<int> $expectedEcSymbols
     */
    #[DataProvider('dataGetters')]
    public function testGetters(
        array $codeword,
        int $numEcSymbols,
        array $errorPositions,
        array $expectedData,
        array $expectedEcSymbols
    ): void {
        $decoded = new DecodedCodeword($codeword, $numEcSymbols, $errorPositions);

        $this->assertSame($codeword, $decoded->codeword());
        $this->assertSame($expectedData, $decoded->data());
        $this->assertSame($expectedEcSymbols, $decoded->ecSymbols());
        $this->assertSame($errorPositions, $decoded->errorPositions());
        $this->assertSame(count($errorPositions), $decoded->numErrors());
        $this->assertSame($errorPositions !== [], $decoded->hasErrors());
    }

    /**
     * @return array<string, array{list<int>, int, list<int>, list<int>, list<int>}>
     */
    public static function dataGetters(): array
    {
        return [
            'no error' => [[1, 2, 3, 4, 5], 2, [], [1, 2, 3], [4, 5]],
            'two errors' => [[1, 2, 3, 4, 5], 3, [0, 4], [1, 2], [3, 4, 5]],
        ];
    }
}
