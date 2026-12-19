# What PHPStan checks

## Base and stricter analysis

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

## Always on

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
  ([`StaticConstructorPropertiesExtension`](../src/PhpStan/Properties/StaticConstructorPropertiesExtension.php)),
  and so does what a console command's `initialize()` assigns (`additionalConstructors`).
- **Deprecations**: [phpstan-deprecation-rules](https://github.com/phpstan/phpstan-deprecation-rules), loaded by
  `phpstan/extension-installer`.
- **[phpstan-strict-rules](https://github.com/phpstan/phpstan-strict-rules)**, one rule at a time (`allRules: false`):
  only those that catch bugs (`requireParentConstructorCall`, `illegalConstructorMethodCall`, `dynamicCallOnStaticMethod`,
  `matchingInheritedMethodNames`, `overwriteVariablesWithLoop`, `strictArrayFilter`, `numericOperandsInArithmeticOperators`,
  `uselessCast`, `switchConditionsMatchingType`, `noVariableVariables`). Not the loose comparisons, `in_array()` without
  `strict`, booleans in conditions, `empty()`, `?:` nor backticks; and the maybes in method signatures it would turn on
  stay off.

## The standard's own rules

In [`src/PhpStan/Rules`](../src/PhpStan/Rules), registered in [`rules/extra.neon`](../src/PhpStan/config/rules/extra.neon)
and configured under `extra`. Each error has an identifier, to ignore it or put it in the baseline.

| Rule                                                              | Reports                                               | Parameter                                   | Base / strict | Identifier |
|-------------------------------------------------------------------|-------------------------------------------------------|---------------------------------------------|:-------------:|------------|
| [`NamingRule`](../src/PhpStan/Rules/NamingRule.php)                  | A class, interface or trait without its suffix        | `extra.naming.suffixes`, `interfaceSuffix`, `traitSuffix` | ✔ / ✔ | `extra.classSuffix` |
| [`NamingRule`](../src/PhpStan/Rules/NamingRule.php)                  | A class constant not in `UPPER_CASE`                  | `extra.naming.uppercaseConstants`           | ✔ / ✔         | `extra.constantCase` |
| [`TypedConstantRule`](../src/PhpStan/Rules/TypedConstantRule.php)    | A class constant without its type                     | `extra.typedConstants`                      | ✔ / ✔         | `extra.constantType` |
| [`DisallowedCallsRule`](../src/PhpStan/Rules/DisallowedCallsRule.php), [`DisallowedCallablesRule`](../src/PhpStan/Rules/DisallowedCallablesRule.php) | A disallowed function: called, as a callable or through a string | `extra.disallowedCalls` (`functions`) | ✔ / ✔ | One per group (`disallowed.*`) |
| [`DisallowedClassesExtension`](../src/PhpStan/Rules/DisallowedClassesExtension.php) | A disallowed class, a child or an implementation of it, in the usages of its group (`new`, a static call, the type of a property, a parameter or a return...) | `extra.disallowedCalls` (`classes`, `usages`) | ✔ / ✔ | One per group (`disallowed.*`) |
| [`CaughtExceptionRule`](../src/PhpStan/Rules/CaughtExceptionRule.php) | An empty catch without a comment                     | `extra.caughtExceptions.emptyCatch`         | ✔ / ✔         | `extra.emptyCatch` |
| [`CaughtExceptionRule`](../src/PhpStan/Rules/CaughtExceptionRule.php) | An exception thrown from a catch without the caught one as its previous | `extra.caughtExceptions.previousException` | ✔ / ✔ | `extra.previousException` |
| [`FinalClassRule`](../src/PhpStan/Rules/FinalClassRule.php)          | A class that nothing extends and is not final         | `extra.finalClasses`                        | — / ✔         | `extra.finalClass` |
| [`ReadonlyPropertyRule`](../src/PhpStan/Rules/ReadonlyPropertyRule.php) | A property only the constructor assigns, not readonly; a final class with only readonly properties, not readonly | `extra.readonlyProperties`                | — / ✔         | `extra.readonlyProperty`, `extra.readonlyClass` |

A project turns a boolean parameter off with `false` in its `phpstan.dist.neon`.

### Names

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

### Disallowed calls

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
`function_exists('dd')` passes. [`DisallowedCallsRule`](../src/PhpStan/Rules/DisallowedCallsRule.php) checks the calls,
`eval`, `exit` and `die`, [`DisallowedCallablesRule`](../src/PhpStan/Rules/DisallowedCallablesRule.php) the first-class
callables (`exec(...)`), [`DisallowedClassesExtension`](../src/PhpStan/Rules/DisallowedClassesExtension.php) the classes (a PHPStan restricted usage extension, which PHPStan asks at every usage of a class name); they share the list in [`DisallowedCallsChecker`](../src/PhpStan/Rules/DisallowedCallsChecker.php).

### Caught exceptions

[`CaughtExceptionRule`](../src/PhpStan/Rules/CaughtExceptionRule.php) keeps caught exceptions from being lost:

- `emptyCatch`: a catch with nothing in it, not even a comment that says why the exception is ignored.
- `previousException`: a new exception thrown from a catch, with `new` or a static factory, without the caught one,
  when it takes a `Throwable`. It passes with `new PaymentFailedException('...', 0, $exception)`,
  `previous: $exception`, `PaymentFailedException::because('...', $exception)`, or inside another exception created
  with it in the catch (`$wrapped = ...($exception)`), so its message and trace stay. A catch without a variable that
  throws is reported too. The throws of a nested catch or a closure are theirs.

### Final classes and readonly properties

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

## Symfony, Doctrine and Laravel

[`extensions.php`](../src/PhpStan/config/extensions.php) includes the configuration of each extension the project has,
each in its own file of [`rules/`](../src/PhpStan/config/rules). What it reads from the project (Messenger's wrappers,
Doctrine's types, the controllers) goes in a file of the system's temporary folder named after its contents
([`ComputedConfig`](../src/PhpStan/ComputedConfig.php)): PHPStan caches its container by its config files, so a change in
the project rebuilds it instead of staying frozen in the cache.

| Extension                  | When                                                    | What the standard adds |
|----------------------------|---------------------------------------------------------|------------------------|
| `phpstan/phpstan-symfony`  | A Symfony application (FrameworkBundle and `bin/console`) | [`symfony.neon`](../src/PhpStan/config/rules/symfony.neon): the project's console and the path of its dev container, from its kernel: `KERNEL_CLASS` if the project sets it, or else the one its `bin/console` imports (`App\Kernel` by default). Always the dev environment, whatever `APP_ENV` the container sets. And Messenger's `handleTraitWrappers`, found in `src/` ([`HandleTraitWrappers`](../src/PhpStan/Symfony/HandleTraitWrappers.php)): the public methods that call `HandleTrait`'s `$this->handle()` (the trait used by the class or by a parent) or read the `HandledStamp`'s result (a `BaseController`'s `queryHandler()`), for their class, every class that extends it and the interfaces of those classes that declare it, so each call returns the handler's type instead of `mixed` |
| `phpstan/phpstan-doctrine` | 2.0.28 or later, with DoctrineBundle (older: nothing added) | [`doctrine.neon`](../src/PhpStan/config/rules/doctrine.neon): Doctrine's registry, so each entity is checked with its own EntityManager; `reportUnknownTypes`; a descriptor for each custom DBAL type of the project's container (the `ReflectionDescriptor`s it would otherwise list one by one in its `services`) |
| `larastan/larastan`        | 3.12 or later, in a Laravel project (older: nothing added) | [`laravel.neon`](../src/PhpStan/config/rules/laravel.neon): Larastan boots the application by itself; the standard adds its checks of queued jobs (a job dispatched inside a transaction before the commit, a batched job without `Batchable`, a unique job in a batch or without `uniqueId()`, a model serialized whole) |

The framework's controller is also added to `extra.naming.suffixes` when the project has Symfony's FrameworkBundle or
Laravel.
