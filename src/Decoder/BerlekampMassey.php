<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Decoder;

use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;

/**
 * Berlekamp-Massey algorithm: finds the error locator polynomial Λ(x) = (1 - X_1·x)(1 - X_2·x)…(1 - X_v·x)
 * from the syndromes, where X_k = α^(j_k) and j_k is the degree of the k-th erroneous symbol.
 */
final class BerlekampMassey
{
    public function __construct(private readonly CodeField $codeField)
    {
    }

    /**
     * @param list<int> $syndromes
     */
    public function errorLocator(array $syndromes): PolynomialImmutable
    {
        $field = $this->codeField->field();
        $locator = PolynomialImmutable::one($field);
        $previousLocator = PolynomialImmutable::one($field);
        $previousDiscrepancy = 1;
        $numErrors = 0;
        $shift = 1;

        foreach ($syndromes as $r => $syndrome) {
            // discrepancy between the syndrome and the one predicted by the current locator
            $discrepancy = $syndrome;
            for ($i = 1; $i <= $numErrors; $i++) {
                $discrepancy = $field->add(
                    $discrepancy,
                    $field->multiply($locator->coefficientAt($i), $syndromes[$r - $i])
                );
            }

            if ($discrepancy === 0) {
                $shift++;
                continue;
            }

            $correction = $previousLocator->mul(
                PolynomialImmutable::monomial($field, $shift, $field->divide($discrepancy, $previousDiscrepancy))
            );

            if (2 * $numErrors <= $r) {
                $previousLocator = $locator;
                $locator = $locator->sub($correction);
                $numErrors = $r + 1 - $numErrors;
                $previousDiscrepancy = $discrepancy;
                $shift = 1;
            } else {
                $locator = $locator->sub($correction);
                $shift++;
            }
        }

        return $locator;
    }
}
