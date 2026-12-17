<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Tests;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\ReedSolomon\Exception\InvalidCodewordException;
use Guillaumetissier\ReedSolomon\Exception\TooManyErrorsException;
use Guillaumetissier\ReedSolomon\Exception\UnsupportedFieldException;
use Guillaumetissier\ReedSolomon\ReedSolomon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ReedSolomonTest extends TestCase
{
    /** "HELLO WORLD" in a 1-M QR code: 16 data codewords and their 10 error correction codewords */
    private const QR_DATA = [32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17];
    private const QR_EC = [196, 35, 39, 119, 235, 215, 231, 226, 93, 23];

    /**
     * @param list<int> $data
     * @param list<int> $expected
     */
    #[DataProvider('dataEncode')]
    public function testEncode(
        int $order,
        int $firstConsecutiveRoot,
        array $data,
        int $numEcSymbols,
        array $expected
    ): void {
        $this->assertSame(
            $expected,
            ReedSolomon::create(new GaloisField($order), $firstConsecutiveRoot)->encode($data, $numEcSymbols)
        );
    }

    /**
     * @return array<string, array{int, int, list<int>, int, list<int>}>
     */
    public static function dataEncode(): array
    {
        return [
            'QR code 1-M "HELLO WORLD"' => [256, 0, self::QR_DATA, 10, self::QR_EC],
            'zero data' => [256, 0, [0, 0, 0], 4, [0, 0, 0, 0]],
            'GF(16), first consecutive root 1' => [16, 1, [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11], 4, [11, 10, 14, 6]],
        ];
    }

    /**
     * @param list<int> $codeword
     * @param list<int> $expectedCodeword
     * @param list<int> $expectedErrorPositions
     */
    #[DataProvider('dataDecode')]
    public function testDecode(
        int $order,
        int $firstConsecutiveRoot,
        array $codeword,
        int $numEcSymbols,
        array $expectedCodeword,
        array $expectedErrorPositions
    ): void {
        $decoded = ReedSolomon::create(new GaloisField($order), $firstConsecutiveRoot)
            ->decode($codeword, $numEcSymbols);

        $this->assertSame($expectedCodeword, $decoded->codeword());
        $this->assertSame($expectedErrorPositions, $decoded->errorPositions());
    }

    /**
     * @return array<string, array{int, int, list<int>, int, list<int>, list<int>}>
     */
    public static function dataDecode(): array
    {
        $qr = [...self::QR_DATA, ...self::QR_EC];
        $gf16 = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 11, 10, 14, 6];

        return [
            'no error' => [256, 0, $qr, 10, $qr, []],
            'one error in the data' => [256, 0, self::withErrors($qr, [3 => 0]), 10, $qr, [3]],
            'one error in the EC symbols' => [256, 0, self::withErrors($qr, [25 => 0]), 10, $qr, [25]],
            '5 errors (maximum), first symbols' => [
                256, 0, self::withErrors($qr, [0 => 1, 1 => 2, 2 => 3, 3 => 4, 4 => 5]), 10, $qr, [0, 1, 2, 3, 4],
            ],
            '5 errors (maximum), spread' => [
                256, 0, self::withErrors($qr, [0 => 255, 7 => 0, 12 => 1, 19 => 100, 25 => 77]), 10, $qr,
                [0, 7, 12, 19, 25],
            ],
            'GF(16), first consecutive root 1, no error' => [16, 1, $gf16, 4, $gf16, []],
            'GF(16), first consecutive root 1, 2 errors' => [
                16, 1, self::withErrors($gf16, [0 => 0, 14 => 15]), 4, $gf16, [0, 14],
            ],
        ];
    }

    /**
     * @param list<int> $errorPositions
     */
    #[DataProvider('dataDecodeTooManyErrors')]
    public function testDecodeTooManyErrors(array $errorPositions): void
    {
        $errors = array_fill_keys($errorPositions, 0x55);
        $codeword = [];
        foreach ([...self::QR_DATA, ...self::QR_EC] as $index => $symbol) {
            $codeword[] = $symbol ^ ($errors[$index] ?? 0);
        }

        $this->expectException(TooManyErrorsException::class);
        ReedSolomon::create(new GaloisField(256))->decode($codeword, 10);
    }

    /**
     * @return array<string, array{list<int>}>
     */
    public static function dataDecodeTooManyErrors(): array
    {
        return [
            '6 errors, first symbols' => [[0, 1, 2, 3, 4, 5]],
            '6 errors, last symbols' => [[20, 21, 22, 23, 24, 25]],
            '6 errors, spread' => [[0, 5, 10, 15, 20, 25]],
            '8 errors' => [[1, 3, 5, 7, 9, 11, 13, 15]],
        ];
    }

    /**
     * Encodes random data, adds up to numEcSymbols / 2 random errors at random positions, and decodes.
     */
    #[DataProvider('dataRoundTrip')]
    public function testRoundTrip(int $order, int $firstConsecutiveRoot, int $seed): void
    {
        mt_srand($seed);
        $reedSolomon = ReedSolomon::create(new GaloisField($order), $firstConsecutiveRoot);
        $length = mt_rand(2, min(60, $order - 1));
        $numEcSymbols = mt_rand(1, $length - 1);
        $data = [];
        for ($i = 0; $i < $length - $numEcSymbols; $i++) {
            $data[] = mt_rand(0, $order - 1);
        }
        $codeword = [...$data, ...$reedSolomon->encode($data, $numEcSymbols)];

        $positions = range(0, $length - 1);
        shuffle($positions);
        $positions = array_slice($positions, 0, mt_rand(0, intdiv($numEcSymbols, 2)));
        sort($positions);
        $received = $codeword;
        foreach ($positions as $position) {
            $received[$position] ^= mt_rand(1, $order - 1);
        }

        $decoded = $reedSolomon->decode($received, $numEcSymbols);

        $this->assertSame($codeword, $decoded->codeword());
        $this->assertSame($data, $decoded->data());
        $this->assertSame($positions, $decoded->errorPositions());
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function dataRoundTrip(): array
    {
        $cases = [];
        foreach ([[256, 0], [256, 1], [16, 0], [16, 1], [8, 2], [1024, 0]] as [$order, $firstConsecutiveRoot]) {
            for ($seed = 1; $seed <= 10; $seed++) {
                $cases["GF($order), b = $firstConsecutiveRoot, seed $seed"] = [$order, $firstConsecutiveRoot, $seed];
            }
        }

        return $cases;
    }

    /**
     * @param list<int> $data
     */
    #[DataProvider('dataEncodeInvalidArguments')]
    public function testEncodeInvalidArguments(array $data, int $numEcSymbols): void
    {
        $this->expectException(InvalidCodewordException::class);
        ReedSolomon::create(new GaloisField(16))->encode($data, $numEcSymbols);
    }

    /**
     * @return array<string, array{list<int>, int}>
     */
    public static function dataEncodeInvalidArguments(): array
    {
        return [
            'no data' => [[], 2],
            'no EC symbol' => [[1, 2, 3], 0],
            'negative number of EC symbols' => [[1, 2, 3], -1],
            'codeword longer than 15 symbols in GF(16)' => [array_fill(0, 12, 1), 4],
            'symbol outside the field' => [[1, 16, 3], 2],
            'negative symbol' => [[1, -1, 3], 2],
        ];
    }

    /**
     * @param list<int> $codeword
     */
    #[DataProvider('dataDecodeInvalidArguments')]
    public function testDecodeInvalidArguments(array $codeword, int $numEcSymbols): void
    {
        $this->expectException(InvalidCodewordException::class);
        ReedSolomon::create(new GaloisField(16))->decode($codeword, $numEcSymbols);
    }

    /**
     * @return array<string, array{list<int>, int}>
     */
    public static function dataDecodeInvalidArguments(): array
    {
        return [
            'empty codeword' => [[], 1],
            'no EC symbol' => [[1, 2, 3], 0],
            'only EC symbols' => [[1, 2, 3], 3],
            'codeword longer than 15 symbols in GF(16)' => [array_fill(0, 16, 1), 4],
            'symbol outside the field' => [[1, 16, 3], 2],
        ];
    }

    #[DataProvider('dataCreateUnsupportedField')]
    public function testCreateUnsupportedField(int $order): void
    {
        $this->expectException(UnsupportedFieldException::class);
        ReedSolomon::create(new GaloisField($order));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function dataCreateUnsupportedField(): array
    {
        return [
            'GF(7)' => [7],
            'GF(2)' => [2],
        ];
    }

    /**
     * @param list<int> $codeword
     * @param array<int, int> $errors new value of the symbol by index (flipped if it is the original one)
     * @return list<int>
     */
    private static function withErrors(array $codeword, array $errors): array
    {
        foreach ($errors as $index => $value) {
            $codeword[$index] = $value === $codeword[$index] ? $value ^ 1 : $value;
        }

        return $codeword;
    }
}
