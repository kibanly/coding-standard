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
adds, and why, is below.

## Index

- [Installation](#installation)
- [Configuration](#configuration)
  - [PHP-CS-Fixer](#php-cs-fixer)
  - [PHPStan](#phpstan)
- [What PHP-CS-Fixer changes](#what-php-cs-fixer-changes)
- [What PHPStan checks](#what-phpstan-checks)
  - [Base and stricter analysis](#base-and-stricter-analysis)
  - [Always on](#always-on)
  - [The standard's own rules](#the-standards-own-rules)
  - [Symfony, Doctrine and Laravel](#symfony-doctrine-and-laravel)
- [Commands](#commands)
- [Adopting it in an existing project](#adopting-it-in-an-existing-project)
- [Changing a rule](#changing-a-rule)
- [Versioning](#versioning)
- [Development](#development)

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

## What PHP-CS-Fixer changes

`@CodingStandard/standard` is:

1. The sets `@Symfony` and `@Symfony:risky`.
2. The migrations to PHP 8.5 and the newest PHPUnit, written out rule by rule (`??=`, arrow functions,
   `declare(strict_types=1)`, PHPUnit's dedicated assertions...).
3. What the team changes or adds, grouped by what it is about:

| Topic        | Rule                                                                                                   |
|--------------|--------------------------------------------------------------------------------------------------------|
| PHPUnit      | Attributes instead of annotations; a test marked `#[Test]` instead of the `test` prefix; `assertSame()` instead of `assertEquals()` |
| Classes      | The order of the class elements (static methods go with the rest)                                     |
| Commas       | No trailing comma added in multiline arrays, parameters or calls                                      |
| Layout       | A `throw` left on several lines; an empty body as `{}`; the `=` of consecutive assignments and the `=>` of arrays aligned |
| PHPDoc       | No full stop added to the summary                                                                      |
| Functions    | A `\` before every native function (not only those PHP optimizes): ClockMock and php-mock, which declare `time()` and the like in the tested class's namespace, no longer replace them; use a clock (`symfony/clock`) instead |
| Comparisons  | No `==` changed into `===`                                                                             |

## What PHPStan checks

### Base and stricter analysis

|                                                                                          | `rules.neon` | `rules-strict.neon` |
|------------------------------------------------------------------------------------------|:------------:|:-------------------:|
| [Level](https://phpstan.org/user-guide/rule-levels)                                      | 5            | 8 (union types and nullability) |
| Value types of arrays and types of generics (`missingType.iterableValue`, `missingType.generics`) | —     | not asked for       |
| An implementation's `@throws` is its interface's or a subtype (`exceptions.check.throwTypeCovariance`) | — | ✔               |
| Unions like `array_keys()`' `int\|string` checked as any other (`checkBenevolentUnionTypes`) | —        | ✔                   |
| An offset of an array of known shape that may not exist (`reportPossiblyNonexistentConstantArrayOffset`) | — | ✔             |
| `#[\Override]` on what overrides a parent's method or property (`phpstan --fix` adds it)  | —            | ✔                   |
| Final classes (`extra.finalClasses`)                                                     | —            | ✔                   |
| Readonly properties (`extra.readonlyProperties`)                                         | —            | ✔                   |
| `%d` only with an int and `%s` only with a string in `sprintf()` (`checkStrictPrintfPlaceholderTypes`) | — | ✔                |
| [bleedingEdge](https://phpstan.org/blog/what-is-bleeding-edge)                           | The toggles that catch bugs and cost nothing, one at a time (`checkPrintfParameterTypes`, `checkDateIntervalConstructor`, `sortWithoutEffect`, `unnecessaryNullCoalesce`, `switchConditionAlwaysFalse`, `backedEnumFromParameterType`...) | Also `bleedingEdge` itself and the toggles with more noise or that change how types are inferred: unused variables and parameters, `reportTooWideBool`, signatures and generics inferred from their usage, and `reportNestedTooWideType` (a type that is never there inside another, as the `null` of an `array<string, int\|null>` never returned), which PHPStan still leaves off in `bleedingEdge.neon` |

`#[\Override]` is only in the stricter analysis because it was the noisiest when a project adopted the standard (more
than half of the errors). The base does not load `bleedingEdge.neon` whole: none of its toggles asks for PHPStan's
own types in a PHPDoc.

### Always on

Both files have:

- **Ignores with a reason**: every `@phpstan-ignore` says why (`reportIgnoresWithoutComments`), and an ignore that no
  longer matches is reported (`reportUnmatchedIgnoredErrors`).
- **`@var` tags**: a `@var` never hides a type PHPStan knows better (`reportAnyTypeWideningInVarTag`) and one that does
  not match is reported.
- **Validation kept**: a check that only contradicts the PHPDoc is not reported as always true or false, so a value
  object's validation of its input stays (`treatPhpDocTypesAsCertain: false`).
- **An application** (`projectType: closed`): too wide return types are checked also on what could be overridden,
  looking at the subclasses.
- **PHPStan's stricter checks**: a variable defined only in a loop or a block, dynamic properties, the maybes in
  property PHPDocs, too wide types, typed properties left uninitialized. What a named constructor always assigns on the
  `new static()`, `new self()` or `self::fromString()` it returns (as the value objects' traits do) counts as
  initialized, when the constructor is private, or protected in a final class (a child of a class with a protected
  one could add a public one; over a private one it is rare, and not checked) and every method that returns a new instance, static or not, assigns it
  ([`StaticConstructorPropertiesExtension`](src/PhpStan/Properties/StaticConstructorPropertiesExtension.php)),
  and so does what a console command's `initialize()` assigns (`additionalConstructors`).
- **Deprecations**: [phpstan-deprecation-rules](https://github.com/phpstan/phpstan-deprecation-rules), loaded by
  `phpstan/extension-installer`.
- **[phpstan-strict-rules](https://github.com/phpstan/phpstan-strict-rules)**, one rule at a time (`allRules: false`):
  only those that catch bugs (`requireParentConstructorCall`, `illegalConstructorMethodCall`, `dynamicCallOnStaticMethod`,
  `matchingInheritedMethodNames`, `overwriteVariablesWithLoop`, `strictArrayFilter`, `numericOperandsInArithmeticOperators`,
  `uselessCast`, `switchConditionsMatchingType`, `noVariableVariables`). Not the loose comparisons, `in_array()` without
  `strict`, booleans in conditions, `empty()`, `?:` nor backticks; and the maybes in method signatures it would turn on
  stay off.

### The standard's own rules

In [`src/PhpStan/Rules`](src/PhpStan/Rules), registered in [`rules/extra.neon`](src/PhpStan/config/rules/extra.neon)
and configured under `extra`. Each error has an identifier, to ignore it or put it in the baseline.

| Rule                                                              | Reports                                               | Parameter                                   | Base / strict | Identifier |
|-------------------------------------------------------------------|-------------------------------------------------------|---------------------------------------------|:-------------:|------------|
| [`NamingRule`](src/PhpStan/Rules/NamingRule.php)                  | A class, interface or trait without its suffix        | `extra.naming.suffixes`, `interfaceSuffix`, `traitSuffix` | ✔ / ✔ | `extra.classSuffix` |
| [`NamingRule`](src/PhpStan/Rules/NamingRule.php)                  | A class constant not in `UPPER_CASE`                  | `extra.naming.uppercaseConstants`           | ✔ / ✔         | `extra.constantCase` |
| [`TypedConstantRule`](src/PhpStan/Rules/TypedConstantRule.php)    | A class constant without its type                     | `extra.typedConstants`                      | ✔ / ✔         | `extra.constantType` |
| [`DisallowedCallsRule`](src/PhpStan/Rules/DisallowedCallsRule.php), [`DisallowedCallablesRule`](src/PhpStan/Rules/DisallowedCallablesRule.php) | A disallowed function: called, as a callable or through a string | `extra.disallowedCalls` (`functions`) | ✔ / ✔ | One per group (`disallowed.*`) |
| [`DisallowedClassesExtension`](src/PhpStan/Rules/DisallowedClassesExtension.php) | A disallowed class, a child or an implementation of it, in the usages of its group (`new`, a static call, the type of a property, a parameter or a return...) | `extra.disallowedCalls` (`classes`, `usages`) | ✔ / ✔ | One per group (`disallowed.*`) |
| [`CaughtExceptionRule`](src/PhpStan/Rules/CaughtExceptionRule.php) | An empty catch without a comment                     | `extra.caughtExceptions.emptyCatch`         | ✔ / ✔         | `extra.emptyCatch` |
| [`CaughtExceptionRule`](src/PhpStan/Rules/CaughtExceptionRule.php) | An exception thrown from a catch without the caught one as its previous | `extra.caughtExceptions.previousException` | ✔ / ✔ | `extra.previousException` |
| [`FinalClassRule`](src/PhpStan/Rules/FinalClassRule.php)          | A class that nothing extends and is not final         | `extra.finalClasses`                        | — / ✔         | `extra.finalClass` |
| [`ReadonlyPropertyRule`](src/PhpStan/Rules/ReadonlyPropertyRule.php) | A property only the constructor assigns, not readonly; a final class with only readonly properties, not readonly | `extra.readonlyProperties`                | — / ✔         | `extra.readonlyProperty`, `extra.readonlyClass` |

A project turns a boolean parameter off with `false` in its `phpstan.dist.neon`.

#### Names

| What                                     | Ends in                                         |
|------------------------------------------|-------------------------------------------------|
| What implements `\Throwable`             | `Exception` (an interface: `ExceptionInterface`, like Symfony's) |
| An interface                             | `Interface` (`extra.naming.interfaceSuffix`)    |
| A trait                                  | `Trait` (`extra.naming.traitSuffix`)            |
| A controller of Symfony or Laravel (`AbstractController`, `Illuminate\Routing\Controller`, and Laravel 11's `App\Http\Controllers\Controller`, which extends nothing) | `Controller` |

- `extra.naming.suffixes` maps a class or interface to the suffix of what extends or implements it (an interface takes
  that suffix plus `Interface`). `\Throwable: Exception` comes with the standard and the framework's controller is
  added by itself; a project adds its own. A class that does not exist is a non-ignorable error (`extra.namingConfiguration`),
  so a typo does not turn its check off.
- When several match, the closest one wins: a project's base controller over the framework's. When they are unrelated
  (an `\Exception` that is also a `\JsonSerializable`), it may end with any of them.
- `null` in `interfaceSuffix` or `traitSuffix` stops checking it.
- An abstract class needs no `Abstract` prefix.
- A constant that a parent, an interface or a trait declares keeps the name they give it.

#### Disallowed calls

One identifier per group, so a project ignores one group without hiding the others:

| Identifier               | Functions                                                                                      |
|--------------------------|------------------------------------------------------------------------------------------------|
| `disallowed.debug`       | `dd()`, `dump()`, `var_dump()`, `debug_zval_dump()`, `debug_print_backtrace()`, `xdebug_break()`, `error_log()`; `print_r()` and `var_export()` without `return: true` |
| `disallowed.exit`        | `die`, `exit`                                                                                  |
| `disallowed.unsafe`      | `eval()`, `extract()`, `phpinfo()`, `putenv()`, and what reveals the source code or the system, loads code, or handles processes and sockets (`highlight_file()`, `dl()`, `posix_kill()`, `socket_listen()`...) |
| `disallowed.execution`   | Shell commands: `exec()`, `shell_exec()`, `proc_open()`, `system()`...                         |
| `disallowed.unserialize` | `unserialize()` without `allowed_classes` in its options                                       |
| `disallowed.random`      | `rand()`, `mt_rand()`, `uniqid()`, `lcg_value()`: predictable, a PIN or a secret made with them can be guessed; `random_int()` or `random_bytes()` |
| `disallowed.dateTime`    | In the domain model only, whose dates are value objects of its own (a `CreatedAt`, a `Period`...) rather than PHP's: `new \DateTime()`, `new \DateTimeImmutable()` and of their children, their static calls (`createFromFormat()`...), the types of properties, parameters and returns with them (`private \DateTimeImmutable $createdAt`, promoted too) and `date_create*()`, in a `Model`, `Entity`, `VO`, `ValueObject` or `VOS` folder under a `Domain` one (`src/Orders/Domain/Model/`, `src/Domain/Orders/Entity/`); Doctrine's mapping and the clients of third-party APIs, outside them, keep the native dates |

A project adds a group of its own in its `phpstan.dist.neon`, and allows one of the standard's in a path by repeating
its functions or classes with `allowIn`. The repeated entry only allows: it forbids nothing where the standard's does
not apply (`disallowed.dateTime` stays allowed outside the domain model):

```neon
parameters:
    extra:
        disallowedCalls:
            -
                functions: [strtoupper]
                message: 'use mb_strtoupper()'
                identifier: disallowed.multibyte
            -
                functions: [phpinfo]
                message: 'the PHP page reads it'
                identifier: disallowed.unsafe
                allowIn: [src/Infrastructure/Php/PhpRuntime.php]
            -
                classes: [DateTime, DateTimeImmutable]
                message: 'the legacy domain keeps them'
                identifier: disallowed.dateTime
                allowIn: [src/Legacy/Domain/Model]
```

| Key                 | Meaning                                                                                              |
|---------------------|------------------------------------------------------------------------------------------------------|
| `functions`         | In any case, with or without the leading `\`                                                         |
| `classes`           | The same, for a class, its children and its implementations (`classes: [DateTime]`: `new \DateTime()`, `\DateTime::createFromFormat()`, `new Carbon()`), in the usages of `usages` |
| `identifier`        | Letters, digits and dots; checked when the configuration loads                                       |
| `allowIn`           | A file, a folder (with what it holds) or a glob, relative to the project's root (also with `../`) or absolute; a symlink matches its target; code in a trait is in the trait's file |
| `usages`            | Where a class of `classes` is forbidden, as PHPStan's [`ClassNameUsageLocation`](https://apiref.phpstan.org/2.4.x/PHPStan.Rules.ClassNameUsageLocation.html) names them: `new` and `staticMethod` when it is left out; also `property`, `parameter`, `return`, `instanceof`, `catch`, `classExtends`, `classConstant`, `varTag`... A name that is not one is an error when PHPStan starts. A declaration is reported once, though its PHPDoc (`@var`, `@param`, `@return`) names the class again or it is a promoted property |
| `disallowIn`        | The entry applies only in those paths (globs such as `'*/Domain/*Model/*'`, where `*` also crosses folders) and does not apply elsewhere; another entry may still forbid the same function or class there |
| `allowWithArgument` | Allows a call with that argument (`position`, `name`, and `value` if it must have one), as `print_r(..., return: true)`; `key` looks inside an array argument and `notValue` allows any value but that one: `unserialize(..., options: ['allowed_classes' => ...])` passes unless `allowed_classes` may be `true` |

A function is reported when called, taken as a callable (`shell_exec(...)`, `$name(...)`), called through a string or
a variable (`$run = 'exec'; $run(...)`), or passed by its name where a function, a method or a constructor takes a
callable (`array_map('var_dump', ...)`, `call_user_func('exec', ...)`, `$list->map('var_dump')`,
`Closure::fromCallable('exec')`). A parameter that only may be one (`string`, `mixed`) does not count, so
`function_exists('dd')` passes. [`DisallowedCallsRule`](src/PhpStan/Rules/DisallowedCallsRule.php) checks the calls,
`eval`, `exit` and `die`, [`DisallowedCallablesRule`](src/PhpStan/Rules/DisallowedCallablesRule.php) the first-class
callables (`exec(...)`), [`DisallowedClassesExtension`](src/PhpStan/Rules/DisallowedClassesExtension.php) the classes (a PHPStan restricted usage extension, which PHPStan asks at every usage of a class name); they share the list in [`DisallowedCallsChecker`](src/PhpStan/Rules/DisallowedCallsChecker.php).

#### Caught exceptions

[`CaughtExceptionRule`](src/PhpStan/Rules/CaughtExceptionRule.php) keeps caught exceptions from being lost:

- `emptyCatch`: a catch with nothing in it, not even a comment that says why the exception is ignored.
- `previousException`: a new exception thrown from a catch, with `new` or a static factory, without the caught one,
  when it takes a `Throwable`. It passes with `new PaymentFailedException('...', 0, $exception)`,
  `previous: $exception`, `PaymentFailedException::because('...', $exception)`, or inside another exception created
  with it in the catch (`$wrapped = ...($exception)`), so its message and trace stay. A catch without a variable that
  throws is reported too. The throws of a nested catch or a closure are theirs.

#### Final classes and readonly properties

Only in `rules-strict.neon`.

- **`FinalClassRule`** reports a class that no class in `src/` extends. Not an abstract one, nor one marked `@api` or
  `@final` (Symfony's way to say final while the tests still mock it), nor a Doctrine entity the ORM extends with a
  proxy (a mapped superclass or an embeddable is never proxied). With PHP 8.4's native lazy objects (ORM 3.4 or later, always on with
  DoctrineBundle 3) an entity can be final and is reported too; an embeddable always is. It reads the project's
  mapping, XML or attributes, through `doctrine.neon`'s `objectManagerLoader`; without it only `#[ORM\Entity]` tells an
  entity, and the error says so. A class that only the tests extend or mock (`createMock()` cannot mock a final class)
  is reported as well: it is marked `@final`, goes to the baseline or gets an ignore with its reason. Run PHPStan on the
  whole `paths`: on one folder (`phpstan analyse src/Domain`), a class extended in another one is reported. After a
  change to the Doctrine mapping or to native lazy objects, `phpstan clear-result-cache`.
- **`ReadonlyPropertyRule`** reports a private, typed property that only its constructor assigns, once and with `=` on
  `$this` (promoted or not); any other write keeps it mutable, and so does taking it by reference anywhere (a `foreach`
  by reference, `=&`, a destructuring by reference, a method returning it by reference, a promoted parameter by
  reference), also in the code of a trait the class uses (an `unset()` or a reference there breaks it as well). A
  Doctrine `Collection`, a `#[ORM\Version]` field and a generated column are left out: the ORM writes them
  again, which fails on a readonly property (the other mapped fields, the id and the embeddables can be readonly; with
  XML mapping PHPStan cannot see a version field, which then gets an ignore with its reason).

### Symfony, Doctrine and Laravel

[`extensions.php`](src/PhpStan/config/extensions.php) includes the configuration of each extension the project has,
each in its own file of [`rules/`](src/PhpStan/config/rules). What it reads from the project (Messenger's wrappers,
Doctrine's types, the controllers) goes in a file of the system's temporary folder named after its contents
([`ComputedConfig`](src/PhpStan/ComputedConfig.php)): PHPStan caches its container by its config files, so a change in
the project rebuilds it instead of staying frozen in the cache.

| Extension                  | When                                                    | What the standard adds |
|----------------------------|---------------------------------------------------------|------------------------|
| `phpstan/phpstan-symfony`  | A Symfony application (FrameworkBundle and `bin/console`) | [`symfony.neon`](src/PhpStan/config/rules/symfony.neon): the project's console and the path of its dev container, from its kernel: `KERNEL_CLASS` if the project sets it, or else the one its `bin/console` imports (`App\Kernel` by default). Always the dev environment, whatever `APP_ENV` the container sets. And Messenger's `handleTraitWrappers`, found in `src/` ([`HandleTraitWrappers`](src/PhpStan/Symfony/HandleTraitWrappers.php)): the public methods that call `HandleTrait`'s `$this->handle()` (the trait used by the class or by a parent) or read the `HandledStamp`'s result (a `BaseController`'s `queryHandler()`), for their class, every class that extends it and the interfaces of those classes that declare it, so each call returns the handler's type instead of `mixed` |
| `phpstan/phpstan-doctrine` | 2.0.28 or later, with DoctrineBundle (older: nothing added) | [`doctrine.neon`](src/PhpStan/config/rules/doctrine.neon): Doctrine's registry, so each entity is checked with its own EntityManager; `reportUnknownTypes`; a descriptor for each custom DBAL type of the project's container (the `ReflectionDescriptor`s it would otherwise list one by one in its `services`) |
| `larastan/larastan`        | 3.12 or later, in a Laravel project (older: nothing added) | [`laravel.neon`](src/PhpStan/config/rules/laravel.neon): Larastan boots the application by itself; the standard adds its checks of queued jobs (a job dispatched inside a transaction before the commit, a batched job without `Batchable`, a unique job in a batch or without `uniqueId()`, a model serialized whole) |

The framework's controller is also added to `extra.naming.suffixes` when the project has Symfony's FrameworkBundle or
Laravel.

## Commands

The standard brings no `Makefile`. Each project has these targets, run in its PHP container:

```make
cs: ## PHP-CS-Fixer in dry-run: shows the style diff, changes nothing
	bin/php-cs-fixer fix --no-interaction --dry-run --diff

cs-fix: ## PHP-CS-Fixer: applies the code style
	bin/php-cs-fixer fix --no-interaction --diff

phpstan: ## PHPStan with phpstan.dist.neon, on the dev container
	APP_DEBUG=1 bin/console cache:warmup --env=dev --quiet
	bin/phpstan analyse --no-progress --memory-limit=1G

code-check: cs phpstan test-unit ## The coding standard and the tests
```

`code-check` only checks: it is what the pre-commit hook and the CI run. A target that runs `cs-fix` and then
`git add .` stages the whole working tree in every commit, files that were meant to stay out included; fix with
`make cs-fix` and stage by hand.

In a Symfony project PHPStan reads the dev container, so `phpstan` warms it up first; a project without
`bin/console` leaves that line out. `test-unit` is the project's own test target. The tools are in `bin/`, Composer's
`bin-dir` in a Symfony project; in a project without it, `vendor/bin/`.

A pre-commit hook (git's own `core.hooksPath`, or a Composer package that installs hooks) runs that target, often
through a Composer script:

```json
"scripts": {
    "code-check": "make code-check"
}
```

Two more targets are useful in a Symfony project, though the standard does not need them: `config-check` checks what
neither PHP-CS-Fixer nor PHPStan reads (the YAML, `composer.json` and its lock, known vulnerabilities, and that the
container of every environment compiles, gives each service values of its type and uses nothing deprecated, also
`prod` without debug, as deployed), and `outdated` lists the newer versions of the packages `composer.json` requires
directly, to plan updates. `ENVIRONMENTS` lists the project's environments.

```make
ENVIRONMENTS := local test dev prod

config-check: ## YAML, composer.json and its lock, known vulnerabilities, and the container of every environment
	@set -e; \
	run() { printf '\n\033[1;36m▸ %s\033[0m\n\033[2m$$ %s\033[0m\n' "$$1" "$$2"; shift 2; "$$@"; }; \
	run "YAML config" "bin/console lint:yaml config --parse-tags" bin/console lint:yaml config --parse-tags; \
	run "composer.json and composer.lock" "composer validate --check-lock --strict" composer validate --check-lock --strict; \
	run "Known vulnerabilities" "composer audit --locked" composer audit --locked; \
	for env in $(ENVIRONMENTS); do \
		run "Container $$env: clear the cache" "APP_DEBUG=1 bin/console --env=$$env cache:clear --no-warmup --quiet" \
			env APP_DEBUG=1 bin/console --env=$$env cache:clear --no-warmup --quiet; \
		run "Container $$env: compiles, each service gets values of its type" "APP_DEBUG=1 bin/console --env=$$env lint:container" \
			env APP_DEBUG=1 bin/console --env=$$env lint:container; \
		run "Container $$env: nothing deprecated" "APP_DEBUG=1 bin/console --env=$$env debug:container --deprecations" \
			env APP_DEBUG=1 bin/console --env=$$env debug:container --deprecations | tee /dev/stderr | grep -q 'There are no deprecations'; \
	done; \
	run "Container prod without debug, as deployed: clear the cache" "APP_DEBUG=0 bin/console --env=prod cache:clear --no-warmup --quiet" \
		env APP_DEBUG=0 bin/console --env=prod cache:clear --no-warmup --quiet; \
	run "Container prod without debug, as deployed: compiles" "APP_DEBUG=0 bin/console --env=prod lint:container" \
		env APP_DEBUG=0 bin/console --env=prod lint:container; \
	printf '\n\033[1;32mAll configuration checks passed.\033[0m\n'

outdated: ## The newer versions of the packages composer.json requires directly (informative)
	composer outdated --direct
```

## Adopting it in an existing project

Applying the style changes hundreds of files at once. In a commit of its own, listed in `.git-blame-ignore-revs`,
`git blame` keeps showing who wrote each line rather than that commit.

1. Remove what the standard replaces: the project's PHP-CS-Fixer and PHPStan configurations (keep what is its own, to
   bring to the new ones) and, from its `require-dev`, the tools the standard brings at its versions
   ([Installation](#installation)); Composer only warns about those the project does not have. Then install the standard ([Installation](#installation)) and add the two config
   files ([Configuration](#configuration)):

   ```bash
   composer remove --dev friendsofphp/php-cs-fixer kubawerlos/php-cs-fixer-custom-fixers phpstan/phpstan phpstan/extension-installer \
       phpstan/phpstan-deprecation-rules phpstan/phpstan-strict-rules phpstan/phpstan-beberlei-assert \
       shipmonk/phpstan-rules spaze/phpstan-disallowed-calls symplify/phpstan-rules
   composer require --dev kibanly/coding-standard
   ```

2. Set `require.php` of `composer.json` to the PHP of the project's container (`>=8.5`): the set modernises the code
   up to PHP 8.5 and the newest PHPUnit, whatever the project's `composer.json` says.
3. Commit that, then apply the style and commit only what it changed, once the tests pass: the risky rules of
   PHP-CS-Fixer (`call_user_func()` for a direct call, `declare(strict_types=1)`...) change code, not only its
   format. Run PHPStan too before committing. In a project whose tests were in camelCase or had the `test` prefix, run `php-cs-fixer fix`
   twice: the first run names the data providers after the test before it is in snake_case and without the prefix
   (`provide_itAddsTheLines_cases`), the second renames them (`provide_it_adds_the_lines_cases`).
   A `#[Depends('test_creates')]` attribute is not renamed with its test (a `@depends` in the PHPDoc is): fix it by
   hand. A public method of a test class whose name starts with `test` is taken as a test, though it is a helper
   (`tester()`): rename it before. `assertEquals()` becomes `assertSame()`, so a test that compared two equal objects
   that are not the same instance, or `1` with `'1'`, fails: compare their values.

   ```bash
   bin/php-cs-fixer fix
   git commit -am "style: apply the Kibanly coding standard"
   ```

4. List that commit in `.git-blame-ignore-revs`, in the project's root. GitHub reads it by itself; git, once
   configured:

   ```bash
   git rev-parse HEAD >> .git-blame-ignore-revs
   git add .git-blame-ignore-revs && git commit -m "chore: ignore the coding standard's commit in git blame"
   git config blame.ignoreRevsFile .git-blame-ignore-revs
   ```

5. Fix by hand what PHPStan still reports, in commits of their own.
6. Remove the ignores of identifiers the standard does not report, or regenerate the baseline: with
   `reportUnmatchedIgnoredErrors` an ignore that matches nothing fails the analysis. They are those of the packages it
   replaces: `shipmonk.*`, `symplify.*`, `ergebnis.*`, and those of spaze/phpstan-disallowed-calls (`disallowed.function`,
   `disallowed.method`, `disallowed.class`, `disallowed.namespace`...), whose groups are now the standard's
   ([Disallowed calls](#disallowed-calls): `disallowed.debug`, `disallowed.unsafe`...). Each `@phpstan-ignore` in the
   code says why, in brackets after the identifier (`reportIgnoresWithoutComments`); the `ignoreErrors` of
   `phpstan.dist.neon` are not checked.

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
  identifier ([The standard's own rules](#the-standards-own-rules)).

## Versioning

[Semantic Versioning](https://semver.org):

- **Patch** (`1.0.1`): a fix that changes no project's code, such as a loader that failed or the README.
- **Minor** (`1.1.0`): a rule or a tool added or made stricter. The checks may fail after the update, and
  PHP-CS-Fixer changes code.
- **Major** (`2.0.0`): a rule set or a config file removed or renamed, or a higher PHP.

The projects require `^1.0` and update the standard in a commit of their own, with what PHP-CS-Fixer changes
and its hash in `.git-blame-ignore-revs` (see [Adopting it](#adopting-it-in-an-existing-project)):

```bash
composer update kibanly/coding-standard
bin/php-cs-fixer fix
```

The standard requires PHP-CS-Fixer, PHPStan and its extensions with `^` (`^3.95.32`, `^2.4.0`...), and each project
fixes their versions in its `composer.lock`: `StandardSet` takes the sets of PHP-CS-Fixer as they come, so a minor
version of PHP-CS-Fixer can bring a new rule to `@Symfony` and change code when the project updates it.

A release is a tag pushed to GitHub, which Packagist picks up by itself through the repository's webhook:

```bash
git tag -a v1.1.0 -m "v1.1.0"
git push origin v1.1.0
```

The CI ([`ci.yml`](.github/workflows/ci.yml)) runs `make code-check` on every push and pull request, and also
installs the package as a project would, from its archive (`composer archive`, the files `.gitattributes` keeps) at the
lowest and the highest versions of its dependencies, and runs both tools with the configuration of this README.

## Development

```bash
make install      # also runs make install-hooks: git uses .githooks/, so each commit runs make code-check first
make code-check   # the library's own standard and the tests
make consumer-test        # the package installed from its archive in a throwaway project, both tools run on it
make consumer-test-lowest # the same at the lowest versions of its dependencies
```

Every rule, collector and extension of `src/` must be a service with its tag in `rules/extra.neon`
(`ExtensionsRegisteredTest`), and the tests of the rules check the identifiers of their errors too, as projects ignore
them by those. The tests run PHP-CS-Fixer and PHPStan with a project's configuration
(`tests/Fixtures/php-cs-fixer/.php-cs-fixer.dist.php`, `tests/Fixtures/phpstan/phpstan.dist.neon`) in a throwaway
project, on the fixtures of `tests/Fixtures/`, whose `input.php` must give its `expected.php`:

- `php-cs-fixer/Project/<file>/`: files of a project (an entity, a use case, a test, a value object, an enum, `Token`
  with the migrations to PHP 8.5, `Notice` with those of older code (`??=`, `list()`, `Stringable`, heredoc), and
  `Report`, with what is left of the team's rules) with the whole standard. Between them they show every rule `StandardSet` changes or adds to the
  sets.
- `phpstan/Project/`: the same error in `src/` and in `tests/`, which its `phpstan.dist.neon` does not analyse: the test lists
  the errors expected, file and line.
- `phpstan/Rules/`: the cases of each of the standard's own rules, for its `RuleTestCase` (`tests/PhpStan/Rules`), which
  checks the message and the line of each error; `properties.php` is that of `StaticConstructorPropertiesExtension`
  (`tests/PhpStan/Properties`), run with PHPStan's own check of uninitialized properties.

A change in the rules changes those files: `UPDATE_FIXTURES=1 bin/phpunit tests/PhpCsFixer` rewrites the
`expected.php`; review the diff before committing it.
