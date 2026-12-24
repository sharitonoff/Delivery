# Contributing

1. Use PHP 8.2 or newer and Composer.
2. Run `composer update`, `composer format` and `composer check`.
3. Preserve existing carrier codes, legacy regexes and match order. New formats should normally be opt-in.
4. Include synthetic regression fixtures, checksum edge cases, and official sources or clearly identified technical references for new formats. Never use live shipment numbers.
5. Update RU/EN names, README and CHANGELOG as appropriate.
6. Run `composer audit`, `composer benchmark -- 10000` and, with PCOV or Xdebug, `composer coverage`.

Open an issue or pull request in the GitHub repository. Report vulnerabilities as described in SECURITY.md.
