<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Decoder;

use Guillaumetissier\GaloisFields\Polynomial\PolynomialInterface;
use Guillaumetissier\ReedSolomon\CodeField;

/**
 * Syndromes S_i = R(α^(b+i)), i = 0..n-1, of the received polynomial R(x), where b is the first consecutive root
 * and n the number of error correction symbols. They are all zero if and only if R(x) is a codeword.
 */
final class SyndromeCalculator
{
    public function __construct(
        private readonly CodeField $codeField,
        private readonly int $firstConsecutiveRoot = 0
    ) {
    }

    /**
     * @return list<int>
     */
    public function calculate(PolynomialInterface $received, int $numEcSymbols): array
    {
        $syndromes = [];
        for ($i = 0; $i < $numEcSymbols; $i++) {
            $syndromes[] = $received->evaluate($this->codeField->alphaPower($this->firstConsecutiveRoot + $i));
        }

        return $syndromes;
    }

    /**
     * @param list<int> $syndromes
     */
    public static function areAllZero(array $syndromes): bool
    {
        return array_filter($syndromes) === [];
    }
}
