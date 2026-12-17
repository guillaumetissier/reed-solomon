<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon;

use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\ReedSolomon\Exception\InvalidCodewordException;
use Guillaumetissier\ReedSolomon\Exception\UnsupportedFieldException;

/**
 * The Galois field GF(2^n) of a Reed-Solomon code, with its primitive element α
 * and the checks shared by the encoder and the decoder.
 *
 * @internal
 */
final class CodeField
{
    /**
     * @throws UnsupportedFieldException
     */
    public function __construct(private readonly GaloisField $field)
    {
        if (!$field->isBinary() || $field->getDegree() < 2) {
            throw UnsupportedFieldException::notBinaryExtensionField($field->getOrder());
        }
    }

    public function field(): GaloisField
    {
        return $this->field;
    }

    /**
     * α^exponent, for any exponent (negative ones included): α^(order-1) = 1.
     */
    public function alphaPower(int $exponent): int
    {
        $period = $this->field->getOrder() - 1;

        return $this->field->exp((($exponent % $period) + $period) % $period);
    }

    /**
     * A codeword holds at most order - 1 symbols (the number of distinct non-zero powers of α).
     */
    public function maxCodewordLength(): int
    {
        return $this->field->getOrder() - 1;
    }

    /**
     * @param array<int, int> $symbols
     * @throws InvalidCodewordException
     */
    public function assertSymbols(array $symbols): void
    {
        foreach ($symbols as $symbol) {
            if (!$this->field->isValidElement($symbol)) {
                throw InvalidCodewordException::notInField($symbol, $this->field->getOrder());
            }
        }
    }

    /**
     * @throws InvalidCodewordException
     */
    public function assertCodewordLength(int $length, int $numEcSymbols): void
    {
        if ($length > $this->maxCodewordLength()) {
            throw InvalidCodewordException::tooLong($length, $this->maxCodewordLength());
        }
        if ($numEcSymbols < 1 || $numEcSymbols >= $length) {
            throw InvalidCodewordException::invalidNumEcSymbols($numEcSymbols, $length);
        }
    }
}
