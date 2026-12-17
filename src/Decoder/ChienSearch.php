<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Decoder;

use Guillaumetissier\GaloisFields\Polynomial\PolynomialInterface;
use Guillaumetissier\ReedSolomon\CodeField;

/**
 * Chien search: the symbol of degree j is erroneous if and only if Λ(α^-j) = 0.
 */
final class ChienSearch
{
    public function __construct(private readonly CodeField $codeField)
    {
    }

    /**
     * @return list<int> degrees of the erroneous symbols (the last symbol of the codeword has degree 0)
     */
    public function errorDegrees(PolynomialInterface $errorLocator, int $codewordLength): array
    {
        $degrees = [];
        for ($degree = 0; $degree < $codewordLength; $degree++) {
            if ($errorLocator->evaluate($this->codeField->alphaPower(-$degree)) === 0) {
                $degrees[] = $degree;
            }
        }

        return $degrees;
    }
}
