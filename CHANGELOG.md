# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed
- Security: `SECURITY.md` (1.x supported, private reporting through GitHub), Dependabot updates for the Composer
  dependencies and the GitHub Actions, and a `composer audit` step in CI. The actions are pinned to commit hashes, with
  `actions/checkout` 7 instead of 4.

## [1.0.0] - 2026-12-17

### Added
- **Reed-Solomon codes over binary Galois fields GF(2^n)**, built on `guillaumetissier/galois-fields`
  - `ReedSolomon::create(GaloisField $field, int $firstConsecutiveRoot = 0)`: `b = 0` for QR codes, `b = 1` for many
    other codes
  - `encode(array $data, int $numEcSymbols)`: systematic encoding, returns the error correction symbols
  - `decode(array $codeword, int $numEcSymbols)`: corrects up to `numEcSymbols / 2` erroneous symbols (syndromes,
    Berlekamp-Massey, Chien search, Forney) and returns a `DecodedCodeword` (`codeword()`, `data()`, `ecSymbols()`,
    `errorPositions()`, `numErrors()`, `hasErrors()`)
  - Exceptions `UnsupportedFieldException`, `InvalidCodewordException` and `TooManyErrorsException`
- Tests: generator polynomials of ISO/IEC 18004 Annex A, "HELLO WORLD" QR code 1-M vector, each decoding step, and
  random round trips in GF(8), GF(16), GF(256) and GF(1024) with up to `numEcSymbols / 2` errors
- CI: PHPUnit on PHP 8.1 to 8.5 (and lowest dependencies on PHP 8.1), PHPStan level max, PHPCS PSR-12
