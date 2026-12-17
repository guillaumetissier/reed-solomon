<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests\Decoder;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\Decoder\SyndromeCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SyndromeCalculatorTest extends TestCase
{
    /**
     * @param list<int> $received
     * @param list<int> $expected
     */
    #[DataProvider('dataCalculate')]
    public function testCalculate(int $firstConsecutiveRoot, array $received, int $numEcSymbols, array $expected): void
    {
        $field = new GaloisField(256);
        $calculator = new SyndromeCalculator(new CodeField($field), $firstConsecutiveRoot);

        $this->assertSame(
            $expected,
            $calculator->calculate(PolynomialImmutable::fromCoefficients($field, $received), $numEcSymbols)
        );
    }

    /**
     * @return array<string, array{int, list<int>, int, list<int>}>
     */
    public static function dataCalculate(): array
    {
        return [
            // a single error e at degree j gives S_i = e·α^(j·i)
            'error 7 at degree 3' => [0, [0, 7, 0, 0, 0], 2, [7, 7 * 8]],
            'error 5 at degree 1' => [0, [0, 0, 0, 0, 5, 0], 4, [5, 10, 20, 40]],
            // with b = 1: S_i = e·α^(j·(i+1))
            'error 5 at degree 1, first consecutive root 1' => [1, [0, 0, 0, 0, 5, 0], 3, [10, 20, 40]],
            // two errors: the syndromes add up
            'errors 9 at degree 4 and 5 at degree 1' => [0, [0, 9, 0, 0, 5, 0], 4, [12, 154, 225, 195]],
            'zero codeword' => [0, [0, 0, 0, 0], 3, [0, 0, 0]],
        ];
    }

    /**
     * @param list<int> $syndromes
     */
    #[DataProvider('dataAreAllZero')]
    public function testAreAllZero(array $syndromes, bool $expected): void
    {
        $this->assertSame($expected, SyndromeCalculator::areAllZero($syndromes));
    }

    /**
     * @return array<string, array{list<int>, bool}>
     */
    public static function dataAreAllZero(): array
    {
        return [
            'all zero' => [[0, 0, 0], true],
            'one non-zero' => [[0, 3, 0], false],
        ];
    }
}
