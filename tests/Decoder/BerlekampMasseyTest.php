<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests\Decoder;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\Decoder\BerlekampMassey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BerlekampMasseyTest extends TestCase
{
    /**
     * @param list<int> $syndromes
     * @param list<int> $expected coefficients of Λ(x), highest degree first
     */
    #[DataProvider('dataErrorLocator')]
    public function testErrorLocator(array $syndromes, array $expected): void
    {
        $locator = (new BerlekampMassey(new CodeField(new GaloisField(256))))->errorLocator($syndromes);

        $this->assertSame($expected, $locator->coefficients());
    }

    /**
     * @return array<string, array{list<int>, list<int>}>
     */
    public static function dataErrorLocator(): array
    {
        return [
            'no error: Λ(x) = 1' => [[0, 0, 0, 0], [1]],
            // Λ(x) = 1 + α^3·x
            'error at degree 3' => [[7, 56], [8, 1]],
            // Λ(x) = 1 + α·x
            'error at degree 1' => [[5, 10, 20, 40], [2, 1]],
            // Λ(x) = (1 + α·x)(1 + α^4·x) = α^5·x^2 + (α + α^4)·x + 1
            'errors at degrees 1 and 4' => [[12, 154, 225, 195], [32, 2 ^ 16, 1]],
        ];
    }
}
