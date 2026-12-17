<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests\Decoder;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\Decoder\Forney;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ForneyTest extends TestCase
{
    /**
     * @param list<int> $syndromes
     * @param list<int> $locator coefficients of Λ(x), highest degree first
     * @param list<int> $errorDegrees
     * @param array<int, int> $expected
     */
    #[DataProvider('dataErrorValues')]
    public function testErrorValues(
        int $firstConsecutiveRoot,
        array $syndromes,
        array $locator,
        array $errorDegrees,
        array $expected
    ): void {
        $field = new GaloisField(256);
        $forney = new Forney(new CodeField($field), $firstConsecutiveRoot);

        $this->assertSame(
            $expected,
            $forney->errorValues($syndromes, PolynomialImmutable::fromCoefficients($field, $locator), $errorDegrees)
        );
    }

    /**
     * @return array<string, array{int, list<int>, list<int>, list<int>, array<int, int>}>
     */
    public static function dataErrorValues(): array
    {
        return [
            'error 7 at degree 3' => [0, [7, 56], [8, 1], [3], [3 => 7]],
            'error 5 at degree 1' => [0, [5, 10, 20, 40], [2, 1], [1], [1 => 5]],
            'error 5 at degree 1, first consecutive root 1' => [1, [10, 20, 40], [2, 1], [1], [1 => 5]],
            'errors 5 at degree 1 and 9 at degree 4' => [
                0, [12, 154, 225, 195], [32, 2 ^ 16, 1], [1, 4], [1 => 5, 4 => 9],
            ],
        ];
    }
}
