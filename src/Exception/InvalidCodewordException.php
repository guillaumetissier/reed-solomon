<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Exception;

use InvalidArgumentException;

final class InvalidCodewordException extends InvalidArgumentException
{
    public static function emptyData(): self
    {
        return new self('There must be at least one data symbol.');
    }

    public static function invalidNumEcSymbols(int $numEcSymbols, int $length): self
    {
        return new self(
            sprintf(
                'The number of error correction symbols must be in the range 1..%d, %d given.',
                $length - 1,
                $numEcSymbols
            )
        );
    }

    public static function tooLong(int $length, int $maxLength): self
    {
        return new self(
            sprintf('A codeword holds at most %d symbols in this field, %d given.', $maxLength, $length)
        );
    }

    public static function notInField(int $symbol, int $order): self
    {
        return new self(
            sprintf(
                '%d is not an element of GF(%d). Symbols must be in the range 0..%d.',
                $symbol,
                $order,
                $order - 1
            )
        );
    }
}
