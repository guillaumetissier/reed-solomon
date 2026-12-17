<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests\Encoder;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\Encoder\GeneratorPolynomial;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GeneratorPolynomialTest extends TestCase
{
    /**
     * @param list<int> $expectedExponents g(x) coefficients as powers of α, highest degree first
     */
    #[DataProvider('dataForNumEcSymbols')]
    public function testForNumEcSymbols(int $firstConsecutiveRoot, int $numEcSymbols, array $expectedExponents): void
    {
        $field = new GaloisField(256);
        $generator = (new GeneratorPolynomial(new CodeField($field), $firstConsecutiveRoot))
            ->forNumEcSymbols($numEcSymbols);

        $this->assertSame(
            $expectedExponents,
            array_map(fn(int $c): int => $field->log($c), $generator->coefficients())
        );
    }

    /**
     * @return array<string, array{int, int, list<int>}>
     */
    public static function dataForNumEcSymbols(): array
    {
        return [
            // ISO/IEC 18004:2015 Annex A
            'QR code, 7 EC codewords' => [0, 7, [0, 87, 229, 146, 149, 238, 102, 21]],
            'QR code, 10 EC codewords' => [0, 10, [0, 251, 67, 46, 61, 118, 70, 64, 94, 32, 45]],
            // (x - α^0)
            'one EC symbol' => [0, 1, [0, 0]],
            // (x - α^1)(x - α^2) = x^2 + (α + α^2)x + α^3 = x^2 + α^26·x + α^3
            'first consecutive root 1, 2 EC symbols' => [1, 2, [0, 26, 3]],
        ];
    }
}
