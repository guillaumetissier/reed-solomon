<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon\Exception;

use InvalidArgumentException;

final class UnsupportedFieldException extends InvalidArgumentException
{
    public static function notBinaryExtensionField(int $order): self
    {
        return new self(
            sprintf(
                'Reed-Solomon codes are only supported over binary extension fields GF(2^n), GF(%d) given.',
                $order
            )
        );
    }
}
