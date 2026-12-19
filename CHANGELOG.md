# Changelog

Every release, by [Semantic Versioning](https://semver.org) (see [Versioning](README.md#versioning)): a minor version
can make a check stricter and PHP-CS-Fixer change code.

## Unreleased

- `require.php` is `^8.5` instead of `>=8.5`: PHP 9 is not taken before it is tested.
- The README is a short guide; the detail of every rule is in `docs/`, which the package now ships.
- `SECURITY.md`, with how to report a vulnerability privately.

## 1.0.0

First release of `kibanly/coding-standard`:

- PHP-CS-Fixer: the rule set `@CodingStandard/standard` (`Kibanly\CodingStandard\PhpCsFixer\StandardSet`).
- PHPStan: `rules.neon` (level 5) and `rules-strict.neon` (level 8), with the standard's own rules (naming, typed
  constants, disallowed calls and classes, caught exceptions, final classes, readonly properties) and the configuration
  of Symfony, Doctrine and Laravel when the project has them.
