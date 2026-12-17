<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Encoder;

use Guillaumetissier\GaloisFields\Polynomial\PolynomialImmutable;
use Guillaumetissier\ReedSolomon\CodeField;

/**
 * Generator polynomial g(x) = (x - α^b)(x - α^(b+1))…(x - α^(b+n-1)) of a code with n error correction symbols,
 * where b is the first consecutive root (0 for QR codes, 1 for many other codes).
 */
final class GeneratorPolynomial
{
    /** @var array<int, PolynomialImmutable> by number of error correction symbols */
    private array $cache = [];

    public function __construct(
        private readonly CodeField $codeField,
        private readonly int $firstConsecutiveRoot = 0
    ) {
    }

    public function firstConsecutiveRoot(): int
    {
        return $this->firstConsecutiveRoot;
    }

    public function forNumEcSymbols(int $numEcSymbols): PolynomialImmutable
    {
        if (isset($this->cache[$numEcSymbols])) {
            return $this->cache[$numEcSymbols];
        }

        $field = $this->codeField->field();
        $generator = PolynomialImmutable::one($field);
        for ($i = 0; $i < $numEcSymbols; $i++) {
            $root = $this->codeField->alphaPower($this->firstConsecutiveRoot + $i);
            $generator = $generator->mul(
                PolynomialImmutable::fromCoefficients($field, [1, $field->subtract(0, $root)])
            );
        }

        return $this->cache[$numEcSymbols] = $generator;
    }
}
