<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Encoder;

use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\Exception\InvalidCodewordException;

/**
 * Systematic encoding: the error correction symbols are the remainder of D(x)·x^n divided by g(x),
 * where D(x) has the data symbols as coefficients (first symbol = highest degree)
 * and n is the number of error correction symbols.
 */
final class ReedSolomonEncoder
{
    public function __construct(
        private readonly CodeField $codeField,
        private readonly GeneratorPolynomial $generatorPolynomial
    ) {
    }

    /**
     * @param list<int> $data
     * @return list<int> the $numEcSymbols error correction symbols, to append to the data
     * @throws InvalidCodewordException
     */
    public function encode(array $data, int $numEcSymbols): array
    {
        if ($data === []) {
            throw InvalidCodewordException::emptyData();
        }
        $this->codeField->assertSymbols($data);
        $this->codeField->assertCodewordLength(count($data) + $numEcSymbols, $numEcSymbols);

        $shiftedData = PolynomialImmutable::fromCoefficients(
            $this->codeField->field(),
            [...$data, ...array_fill(0, $numEcSymbols, 0)]
        );
        $remainder = $shiftedData->mod($this->generatorPolynomial->forNumEcSymbols($numEcSymbols));

        // the leading zero coefficients of the remainder are error correction symbols too
        return [...array_fill(0, $numEcSymbols - count($remainder->coefficients()), 0), ...$remainder->coefficients()];
    }
}
