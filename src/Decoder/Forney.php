<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Decoder;

use Guillaumetissier\GaloisFields\Polynomial\PolynomialArithmetic;
use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;
use Guillaumetissier\ReedSolomon\Exception\TooManyErrorsException;

/**
 * Forney algorithm: the error value of the symbol of degree j, with X = α^j, is
 * e = -X^(1-b)·Ω(X^-1) / Λ'(X^-1), where Ω(x) = S(x)·Λ(x) mod x^n is the error evaluator polynomial,
 * S(x) = S_0 + S_1·x + … + S_(n-1)·x^(n-1), Λ' the formal derivative of Λ and b the first consecutive root.
 */
final class Forney
{
    private readonly PolynomialArithmetic $arithmetic;

    public function __construct(
        private readonly CodeField $codeField,
        private readonly int $firstConsecutiveRoot = 0
    ) {
        $this->arithmetic = new PolynomialArithmetic($codeField->field());
    }

    /**
     * @param list<int> $syndromes
     * @param list<int> $errorDegrees
     * @return array<int, int> error value by degree
     * @throws TooManyErrorsException
     */
    public function errorValues(array $syndromes, PolynomialImmutable $errorLocator, array $errorDegrees): array
    {
        $field = $this->codeField->field();
        $numEcSymbols = count($syndromes);
        $syndromePolynomial = PolynomialImmutable::fromCoefficients($field, array_reverse($syndromes));
        $errorEvaluator = $syndromePolynomial
            ->mul($errorLocator)
            ->mod(PolynomialImmutable::monomial($field, $numEcSymbols));
        $locatorDerivative = $this->arithmetic->derivative($errorLocator);

        $values = [];
        foreach ($errorDegrees as $degree) {
            $inverseLocation = $this->codeField->alphaPower(-$degree);
            $denominator = $locatorDerivative->evaluate($inverseLocation);
            if ($denominator === 0) {
                throw TooManyErrorsException::uncorrectable($numEcSymbols);
            }
            $numerator = $field->multiply(
                $this->codeField->alphaPower($degree * (1 - $this->firstConsecutiveRoot)),
                $errorEvaluator->evaluate($inverseLocation)
            );
            $values[$degree] = $field->subtract(0, $field->divide($numerator, $denominator));
        }

        return $values;
    }
}
