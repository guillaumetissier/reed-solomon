# Reed-Solomon Error Correction for PHP

A PHP library to encode and decode Reed-Solomon codes over binary Galois fields GF(2^n), built on
[guillaumetissier/galois-fields](https://github.com/guillaumetissier/galois-fields).

## What is a Reed-Solomon code?

A Reed-Solomon code appends `n` error correction symbols to a message of data symbols. The resulting codeword can be
read back even if up to `n / 2` of its symbols are wrong, wherever they are. Reed-Solomon codes are used in QR codes,
Data Matrix, Aztec codes, CDs, DVDs, DSL, deep-space communications…

Each symbol is an element of a Galois field GF(2^n): for instance a byte (0..255) in GF(256). A codeword holds at most
2^n - 1 symbols (255 in GF(256)).

## Installation

```bash
composer require guillaumetissier/reed-solomon
```

## Usage

### Encoding

```php
use Guillaumetissier\GaloisFields\GaloisField;
use Guillaumetissier\ReedSolomon\ReedSolomon;

$rs = ReedSolomon::create(new GaloisField(256));

// "HELLO WORLD" in a QR code of version 1, error correction level M: 16 data codewords
$data = [32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17];

$ec = $rs->encode($data, 10);
// [196, 35, 39, 119, 235, 215, 231, 226, 93, 23]

$codeword = [...$data, ...$ec];
```

The encoding is systematic: the codeword is the data followed by the error correction symbols.

### Decoding

```php
use Guillaumetissier\ReedSolomon\Exception\TooManyErrorsException;

$received = $codeword;
$received[0] = 0;     // 3 symbols damaged
$received[7] = 255;
$received[20] = 1;

try {
    $decoded = $rs->decode($received, 10);   // up to 5 errors can be corrected

    $decoded->data();             // the 16 data symbols, corrected
    $decoded->ecSymbols();        // the 10 error correction symbols, corrected
    $decoded->codeword();         // both
    $decoded->errorPositions();   // [0, 7, 20]: indexes of the corrected symbols
    $decoded->numErrors();        // 3
    $decoded->hasErrors();        // true
} catch (TooManyErrorsException $e) {
    // more than 5 symbols are wrong
}
```

Beyond `n / 2` errors, the decoder throws `TooManyErrorsException` most of the time. It may also, rarely, return
another valid codeword: this is a limit of every Reed-Solomon code, not of this library.

### First consecutive root

The generator polynomial of the code is `g(x) = (x - α^b)(x - α^(b+1))…(x - α^(b+n-1))`, where `α` is the primitive
element of the field and `b` the first consecutive root. QR codes use `b = 0`, the default value; many other codes use
`b = 1`:

```php
$rs = ReedSolomon::create(new GaloisField(256), firstConsecutiveRoot: 1);
```

The primitive polynomial of the field is the one of `galois-fields` (`0x11D` for GF(256), the one of QR codes).

### Errors

| Exception | When |
|-----------|------|
| `UnsupportedFieldException` | the field is not a binary extension field GF(2^n), n ≥ 2 |
| `InvalidCodewordException` | no data, number of error correction symbols out of `1..length-1`, codeword longer than 2^n - 1 symbols, symbol outside the field |
| `TooManyErrorsException` | the codeword cannot be corrected |

## How it works

- **Encoding**: the error correction symbols are the remainder of `D(x)·x^n` divided by `g(x)`, where `D(x)` has the
  data symbols as coefficients (first symbol = highest degree).
- **Decoding**:
  1. **Syndromes** `S_i = R(α^(b+i))` of the received polynomial `R(x)`: all zero if there is no error;
  2. **Berlekamp-Massey**: error locator polynomial `Λ(x)`;
  3. **Chien search**: positions of the errors, the roots of `Λ(x)`;
  4. **Forney**: values of the errors, from the error evaluator `Ω(x) = S(x)·Λ(x) mod x^n` and the derivative `Λ'(x)`;
  5. the corrected codeword is checked: its syndromes must all be zero.

## Running Tests

```bash
composer test
```

## Static Analysis

```bash
composer stan
composer cs-check
```

## License

MIT
