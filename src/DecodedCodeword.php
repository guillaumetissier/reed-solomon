<?php

declare(strict_types=1);

namespace Guillaumetissier\ReedSolomon;

/**
 * Result of the decoding: the corrected codeword and the positions of the corrected symbols.
 */
final class DecodedCodeword
{
    /**
     * @param list<int> $codeword corrected codeword: data symbols then error correction symbols
     * @param int $numEcSymbols
     * @param list<int> $errorPositions indexes in the codeword (0 = first symbol), in ascending order
     */
    public function __construct(
        private readonly array $codeword,
        private readonly int $numEcSymbols,
        private readonly array $errorPositions
    ) {
    }

    /**
     * @return list<int>
     */
    public function codeword(): array
    {
        return $this->codeword;
    }

    /**
     * @return list<int>
     */
    public function data(): array
    {
        return array_slice($this->codeword, 0, count($this->codeword) - $this->numEcSymbols);
    }

    /**
     * @return list<int>
     */
    public function ecSymbols(): array
    {
        return array_slice($this->codeword, count($this->codeword) - $this->numEcSymbols);
    }

    /**
     * @return list<int>
     */
    public function errorPositions(): array
    {
        return $this->errorPositions;
    }

    public function numErrors(): int
    {
        return count($this->errorPositions);
    }

    public function hasErrors(): bool
    {
        return $this->errorPositions !== [];
    }
}
