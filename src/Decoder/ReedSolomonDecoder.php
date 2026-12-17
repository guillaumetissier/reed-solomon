<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Decoder;

use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\DecodedCodeword;
use Guillaumetissier\ReedSolomon\Exception\InvalidCodewordException;
use Guillaumetissier\ReedSolomon\Exception\TooManyErrorsException;

/**
 * Corrects up to n/2 erroneous symbols of a codeword with n error correction symbols:
 * syndromes, then Berlekamp-Massey (error locator), Chien search (error positions) and Forney (error values).
 */
final class ReedSolomonDecoder
{
    public function __construct(
        private readonly CodeField $codeField,
        private readonly SyndromeCalculator $syndromeCalculator,
        private readonly BerlekampMassey $berlekampMassey,
        private readonly ChienSearch $chienSearch,
        private readonly Forney $forney
    ) {
    }

    /**
     * @param list<int> $received data symbols then error correction symbols
     * @throws InvalidCodewordException
     * @throws TooManyErrorsException
     */
    public function decode(array $received, int $numEcSymbols): DecodedCodeword
    {
        $length = count($received);
        $this->codeField->assertSymbols($received);
        $this->codeField->assertCodewordLength($length, $numEcSymbols);

        $syndromes = $this->syndromeCalculator->calculate($this->toPolynomial($received), $numEcSymbols);
        if (SyndromeCalculator::areAllZero($syndromes)) {
            return new DecodedCodeword($received, $numEcSymbols, []);
        }

        $errorLocator = $this->berlekampMassey->errorLocator($syndromes);
        $numErrors = $errorLocator->degree();
        if (2 * $numErrors > $numEcSymbols) {
            throw TooManyErrorsException::uncorrectable($numEcSymbols);
        }

        // Λ(x) must have as many roots as its degree, all at positions of the codeword
        $errorDegrees = $this->chienSearch->errorDegrees($errorLocator, $length);
        if (count($errorDegrees) !== $numErrors) {
            throw TooManyErrorsException::uncorrectable($numEcSymbols);
        }

        $field = $this->codeField->field();
        $corrected = $received;
        foreach ($this->forney->errorValues($syndromes, $errorLocator, $errorDegrees) as $degree => $value) {
            $index = $length - 1 - $degree;
            $corrected[$index] = $field->subtract($corrected[$index], $value);
        }

        $syndromes = $this->syndromeCalculator->calculate($this->toPolynomial($corrected), $numEcSymbols);
        if (!SyndromeCalculator::areAllZero($syndromes)) {
            throw TooManyErrorsException::uncorrectable($numEcSymbols);
        }

        $errorPositions = array_map(fn(int $degree): int => $length - 1 - $degree, array_reverse($errorDegrees));

        return new DecodedCodeword($corrected, $numEcSymbols, $errorPositions);
    }

    /**
     * @param list<int> $symbols first symbol = highest degree
     */
    private function toPolynomial(array $symbols): PolynomialImmutable
    {
        return PolynomialImmutable::fromCoefficients($this->codeField->field(), $symbols);
    }
}
