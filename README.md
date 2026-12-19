# Kibanly Coding Standard

[![CI](https://github.com/kibanly/coding-standard/actions/workflows/ci.yml/badge.svg)](https://github.com/kibanly/coding-standard/actions/workflows/ci.yml)
[![Latest Stable Version](https://img.shields.io/packagist/v/kibanly/coding-standard)](https://packagist.org/packages/kibanly/coding-standard)
[![PHP](https://img.shields.io/packagist/dependency-v/kibanly/coding-standard/php)](https://packagist.org/packages/kibanly/coding-standard)
[![License](https://img.shields.io/packagist/l/kibanly/coding-standard)](LICENSE)

Kibanly's coding standard for PHP 8.5+ projects (Symfony 7.4+, Slim, Laravel), the same in every project:

- **PHP-CS-Fixer**: the rule set `@CodingStandard/standard` ([`StandardSet`](src/PhpCsFixer/StandardSet.php)).
- **PHPStan**: a base at level 5 ([`rules.neon`](src/PhpStan/config/rules.neon)) and a stricter analysis at level 8
  ([`rules-strict.neon`](src/PhpStan/config/rules-strict.neon)), with the standard's own rules and the configuration of
  Symfony, Doctrine and Laravel when the project has them.

The standard brings the rules: each project keeps its configuration of PHP-CS-Fixer and PHPStan, with its paths. The
tools are Composer dependencies and run in the project's PHP container.

Each rule of PHP-CS-Fixer is documented in [its rule index](https://cs.symfony.com/doc/rules/index.html) and each
parameter of PHPStan in [its config reference](https://phpstan.org/config-reference); what the standard turns on, off or
adds, and why, is in [`docs/`](#documentation).

- [Installation](#installation)
- [Configuration](#configuration)
- [What it does](#what-it-does)
- [Changing a rule](#changing-a-rule)
- [Versioning](#versioning)
- [Documentation](#documentation)

## Installation

The package is on [Packagist](https://packagist.org/packages/kibanly/coding-standard). It brings
`phpstan/extension-installer`, a Composer plugin the project has to allow in its `composer.json`:

```json
{
    "config": {
        "allow-plugins": {
            "phpstan/extension-installer": true
        }
    }
}
```

```bash
composer require --dev kibanly/coding-standard
```

PHP 8.5 or later, Symfony 7.4 or later in a Symfony project, and PHPUnit 10 or later: the set marks each test with
`#[Test]` instead of the `test` prefix, an attribute PHPUnit 9 does not read, so its tests would stop running
without a word. Composer refuses to install it with PHPUnit 9 (`conflict`).

| Package                                                     | Who requires it                                                                                     |
|-------------------------------------------------------------|-----------------------------------------------------------------------------------------------------|
| `friendsofphp/php-cs-fixer`, `phpstan/phpstan`              | The standard, at the versions it is tested with: remove them from the project's `require-dev` first |
| `phpstan/extension-installer`                               | The standard. A Composer plugin that loads PHPStan's extensions: without `allow-plugins` it does not run |
| `phpstan/phpstan-deprecation-rules`                         | The standard: deprecations, loaded by itself                                                        |
| `phpstan/phpstan-beberlei-assert`                           | The standard: after `Assertion::notNull()` the value is not null; it does nothing without `beberlei/assert` |
| `phpstan/phpstan-symfony`, `phpstan/phpstan-doctrine`, `larastan/larastan` | The project, in its `require-dev` (the standard suggests them): `composer require --dev phpstan/phpstan-symfony phpstan/phpstan-doctrine` |

## Configuration

Each project has two files in its root, with its own paths.

### PHP-CS-Fixer

`.php-cs-fixer.dist.php` registers `@CodingStandard/standard`:

```php
<?php

declare(strict_types=1);

use Kibanly\CodingStandard\PhpCsFixer\StandardSet;
use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$finder = new Finder()
    ->in(__DIR__)
    ->exclude(['config', 'public', 'var', 'vendor'])
    ->notPath(['tests/bootstrap.php'])
    ->ignoreVCSIgnored(ignoreVCSIgnored: true)
    ->ignoreDotFiles(ignoreDotFiles: false);

return new Config()
    ->setRiskyAllowed(true)
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setCacheFile(__DIR__ . '/var/.php-cs-fixer.cache')
    ->setFinder($finder)
    ->registerCustomRuleSets([new StandardSet()])
    ->setRules([StandardSet::NAME => true]);
```

- The set has risky rules (`call_user_func()` for a direct call, `declare(strict_types=1)`...): without
  `setRiskyAllowed(true)`, PHP-CS-Fixer refuses it.
- It does not read the project's `composer.json`: the migrations are written out in the set, the same for every
  project. A rule that a new migration set of PHP-CS-Fixer brings reaches the projects only when it is added to the set.

### PHPStan

`phpstan.dist.neon` includes **one** of the two files: `rules.neon` (level 5) or `rules-strict.neon` (level 8, which
includes `rules.neon`):

```neon
includes:
    # level 5; or rules-strict.neon instead, for the stricter analysis at level 8 (only one of them)
    - vendor/kibanly/coding-standard/src/PhpStan/config/rules.neon

parameters:
    tmpDir: var/cache/phpstan
```

- The standard analyses `src/` (not the tests) of the folder PHPStan runs from: run it from the project's root. A
  project with its code in another folder replaces it with `paths!:` (`app/` in Laravel...).
- The project keeps in its file only what is its own: its checked exceptions (`exceptions`), its `ignoreErrors`.
  Messenger's `handleTraitWrappers` are found by the standard (see Symfony below); a project lists one only if it is
  outside `src/`.
- The loaders of Symfony's console and Doctrine's EntityManager are the standard's
  ([`support/`](src/PhpStan/config/support)): no `tests/Support/PhpStan/`.

## What it does

- **PHP-CS-Fixer** applies `@Symfony` and its risky rules, the migrations to PHP 8.5 and the newest PHPUnit, and a few
  rules of the team's own: PHPUnit attributes and `#[Test]`, `assertSame()`, aligned `=` and `=>`, no trailing commas
  added, a `\` before native functions. Every rule: [docs/php-cs-fixer.md](docs/php-cs-fixer.md).
- **PHPStan** runs at level 5 (`rules.neon`) or 8 (`rules-strict.neon`) with ignores that must say why, the useful
  rules of phpstan-strict-rules and of bleedingEdge, the deprecations, and the standard's own rules:

  | Identifier                                        | Reports                                                         |
  |---------------------------------------------------|-----------------------------------------------------------------|
  | `extra.classSuffix`, `extra.constantCase`         | A class, interface or trait without its suffix; a constant not in `UPPER_CASE` |
  | `extra.constantType`                              | A class constant without its type                               |
  | `disallowed.*`                                    | Debugging left behind, `exit`, unsafe functions, shell commands, `unserialize()` without `allowed_classes`, predictable random numbers, native dates in the domain model |
  | `extra.emptyCatch`, `extra.previousException`     | An empty catch without a comment; an exception thrown from a catch without the caught one |
  | `extra.finalClass` (strict)                       | A class nothing extends, not final                              |
  | `extra.readonlyProperty`, `extra.readonlyClass` (strict) | A property only the constructor assigns, not readonly; a final class with only readonly properties, not readonly |

  With Symfony, Doctrine or Laravel it also configures their PHPStan extensions by itself. Every check, parameter and
  identifier: [docs/phpstan.md](docs/phpstan.md).

## Changing a rule

The standard is the same for every project: change a rule here, for all of them, rather than in one. When a project
really cannot follow one:

- **PHP-CS-Fixer**: a rule after the set in `setRules()` replaces the standard's:

  ```php
  ->setRules([StandardSet::NAME => true, 'php_unit_method_casing' => ['case' => 'camel_case']])
  ```

- **PHPStan**: the project's `phpstan.dist.neon` sets any parameter after the include; the lists (`ignoreErrors`...)
  add to the standard's, and replace it with a `!` after the key (`ignoreErrors!: [...]`). A project starting on an
  old code base begins with a baseline:
  `bin/phpstan analyse --generate-baseline`, then `includes: [phpstan-baseline.neon]`.
  The standard's own rules are turned off with their parameter (`extra.typedConstants: false`) and ignored by their
  identifier ([The standard's own rules](docs/phpstan.md#the-standards-own-rules)).

## Versioning

[Semantic Versioning](https://semver.org):

- **Patch** (`1.0.1`): a fix that changes no project's code, such as a loader that failed or the README.
- **Minor** (`1.1.0`): a rule or a tool added or made stricter. The checks may fail after the update, and
  PHP-CS-Fixer changes code.
- **Major** (`2.0.0`): a rule set or a config file removed or renamed, or a higher PHP.

The projects require `^1.0` and update the standard in a commit of their own, with what PHP-CS-Fixer changes
and its hash in `.git-blame-ignore-revs` (see [Adopting it](docs/adopting.md#adopting-it-in-an-existing-project)):

```bash
composer update kibanly/coding-standard
bin/php-cs-fixer fix
```

The standard requires PHP-CS-Fixer, PHPStan and its extensions with `^` (`^3.95.32`, `^2.4.0`...), and each project
fixes their versions in its `composer.lock`: `StandardSet` takes the sets of PHP-CS-Fixer as they come, so a minor
version of PHP-CS-Fixer can bring a new rule to `@Symfony` and change code when the project updates it.

## Documentation

- [What PHP-CS-Fixer changes](docs/php-cs-fixer.md): the rules the set changes or adds, and why.
- [What PHPStan checks](docs/phpstan.md): the base and the stricter analysis, the standard's own rules and their
  parameters, the disallowed calls and how a project adds or allows one, Symfony, Doctrine and Laravel.
- [Adopting it](docs/adopting.md): the `Makefile` targets of a project and the steps to adopt the standard in an
  existing one.
- [Development](docs/development.md): releases, the CI and the library's tests.
- [Changelog](CHANGELOG.md) and [security policy](SECURITY.md).

## License

[MIT](LICENSE).
