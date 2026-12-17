<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Exception;

use RuntimeException;

final class TooManyErrorsException extends RuntimeException
{
    public static function uncorrectable(int $numEcSymbols): self
    {
        return new self(
            sprintf(
                'The codeword holds more errors than can be corrected with %d error correction symbols (at most %d).',
                $numEcSymbols,
                intdiv($numEcSymbols, 2)
            )
        );
    }
}
