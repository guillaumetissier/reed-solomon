<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests\Decoder;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\Decoder\ChienSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ChienSearchTest extends TestCase
{
    /**
     * @param list<int> $locator coefficients of Λ(x), highest degree first
     * @param list<int> $expected
     */
    #[DataProvider('dataErrorDegrees')]
    public function testErrorDegrees(array $locator, int $codewordLength, array $expected): void
    {
        $field = new GaloisField(256);
        $chienSearch = new ChienSearch(new CodeField($field));

        $this->assertSame(
            $expected,
            $chienSearch->errorDegrees(PolynomialImmutable::fromCoefficients($field, $locator), $codewordLength)
        );
    }

    /**
     * @return array<string, array{list<int>, int, list<int>}>
     */
    public static function dataErrorDegrees(): array
    {
        return [
            'Λ(x) = 1: no error' => [[1], 10, []],
            'Λ(x) = 1 + α^3·x' => [[8, 1], 5, [3]],
            'Λ(x) = (1 + α·x)(1 + α^4·x)' => [[32, 2 ^ 16, 1], 6, [1, 4]],
            // the root α^-4 is outside a codeword of 4 symbols (degrees 0 to 3)
            'root outside the codeword' => [[32, 2 ^ 16, 1], 4, [1]],
        ];
    }
}
