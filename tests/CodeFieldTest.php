<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\ReedSolomon\CodeField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CodeFieldTest extends TestCase
{
    #[DataProvider('dataAlphaPower')]
    public function testAlphaPower(int $order, int $exponent, int $expected): void
    {
        $this->assertSame($expected, (new CodeField(new GaloisField($order)))->alphaPower($exponent));
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function dataAlphaPower(): array
    {
        return [
            'α^0' => [256, 0, 1],
            'α^7' => [256, 7, 128],
            'α^8 = x^4 + x^3 + x^2 + 1' => [256, 8, 0x1D],
            'α^255 = 1' => [256, 255, 1],
            'α^256 = α' => [256, 256, 2],
            'α^-1 = α^254' => [256, -1, 0x8E],
            'α^-255 = 1' => [256, -255, 1],
            'GF(16): α^4 = x + 1' => [16, 4, 3],
            'GF(16): α^-1 = α^14' => [16, -1, 9],
        ];
    }

    #[DataProvider('dataMaxCodewordLength')]
    public function testMaxCodewordLength(int $order, int $expected): void
    {
        $this->assertSame($expected, (new CodeField(new GaloisField($order)))->maxCodewordLength());
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function dataMaxCodewordLength(): array
    {
        return [
            'GF(256)' => [256, 255],
            'GF(16)' => [16, 15],
        ];
    }
}
