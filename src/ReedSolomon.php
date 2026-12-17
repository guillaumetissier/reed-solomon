<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\ReedSolomon\Decoder\BerlekampMassey;
use Guillaumetissier\ReedSolomon\Decoder\ChienSearch;
use Guillaumetissier\ReedSolomon\Decoder\Forney;
use Guillaumetissier\ReedSolomon\Decoder\ReedSolomonDecoder;
use Guillaumetissier\ReedSolomon\Decoder\SyndromeCalculator;
use Guillaumetissier\ReedSolomon\Encoder\GeneratorPolynomial;
use Guillaumetissier\ReedSolomon\Encoder\ReedSolomonEncoder;
use Guillaumetissier\ReedSolomon\Exception\InvalidCodewordException;
use Guillaumetissier\ReedSolomon\Exception\TooManyErrorsException;
use Guillaumetissier\ReedSolomon\Exception\UnsupportedFieldException;

/**
 * Reed-Solomon code over a binary extension field GF(2^n).
 *
 * Usage:
 *   $rs = ReedSolomon::create(new GaloisField(256));   // QR codes: GF(256), first consecutive root 0
 *   $ec = $rs->encode($data, 10);                        // 10 error correction symbols
 *   $decoded = $rs->decode([...$data, ...$ec], 10);      // corrects up to 5 erroneous symbols
 */
final class ReedSolomon
{
    /**
     * @param GaloisField $field binary extension field GF(2^n); a codeword holds at most 2^n - 1 symbols
     * @param int $firstConsecutiveRoot b in the generator polynomial (x - α^b)(x - α^(b+1))…,
     *                                  0 for QR codes, 1 for many other codes
     * @throws UnsupportedFieldException
     */
    public static function create(GaloisField $field, int $firstConsecutiveRoot = 0): self
    {
        $codeField = new CodeField($field);

        return new self(
            new ReedSolomonEncoder($codeField, new GeneratorPolynomial($codeField, $firstConsecutiveRoot)),
            new ReedSolomonDecoder(
                $codeField,
                new SyndromeCalculator($codeField, $firstConsecutiveRoot),
                new BerlekampMassey($codeField),
                new ChienSearch($codeField),
                new Forney($codeField, $firstConsecutiveRoot)
            )
        );
    }

    private function __construct(
        private readonly ReedSolomonEncoder $encoder,
        private readonly ReedSolomonDecoder $decoder
    ) {
    }

    /**
     * @param list<int> $data data symbols
     * @return list<int> the $numEcSymbols error correction symbols, to append to the data
     * @throws InvalidCodewordException
     */
    public function encode(array $data, int $numEcSymbols): array
    {
        return $this->encoder->encode($data, $numEcSymbols);
    }

    /**
     * @param list<int> $codeword received data symbols then error correction symbols
     * @throws InvalidCodewordException
     * @throws TooManyErrorsException if more than $numEcSymbols / 2 symbols are erroneous
     *                                (most of the time: beyond this limit, a wrong correction may also occur)
     */
    public function decode(array $codeword, int $numEcSymbols): DecodedCodeword
    {
        return $this->decoder->decode($codeword, $numEcSymbols);
    }
}
