<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\ClassNameUsageLocation;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ConstantTypeHelper;
use PHPStan\Type\Type;

/**
 * The functions and classes extra.disallowedCalls forbids, each group with its message and identifier, for
 * DisallowedCallsRule (a call, eval, die, exit), DisallowedCallablesRule (exec(...)) and DisallowedClassesExtension
 * (a class, its children or its implementations, in the usages of the entry: new and a static call unless it lists
 * others, such as the type of a property, a parameter or a return).
 *
 * An entry applies everywhere, or only in the paths of its disallowIn. A use is reported when an entry that applies
 * forbids it and none of the entries of its function or class allows it: in a path of allowIn (a file, a folder or a
 * glob, relative to the project or absolute), or with the argument of allowWithArgument (with that value, or any; key
 * looks inside an array argument, and notValue allows any value but that one). A later entry with allowIn or
 * allowWithArgument that repeats a function or class of an earlier one only allows it, so a project allows one of the
 * standard's in a path without forbidding it where the standard's does not apply (disallowed.dateTime outside the
 * domain model).
 *
 * @phpstan-type Allowance array{position: int, name: string, key?: string|null, value?: bool|int|string|null, notValue?: bool|int|string|null}
 * @phpstan-type Disallowed array{functions?: list<string>, classes?: list<string>, message: string, identifier: string, allowWithArgument?: Allowance|null, allowIn?: list<string>, disallowIn?: list<string>, usages?: list<string>}
 * @phpstan-type Normalized array{functions: list<string>, classes: list<string>, allowsOnly: list<string>, message: string, identifier: string, allowWithArgument?: Allowance|null, allowIn?: list<string>, disallowIn?: list<string>, usages?: list<string>}
 */
final readonly class DisallowedCallsChecker
{
    private const string GLOB_CHARACTERS  = '*?[';
    private const string CURRENT_DIR      = '#^\./#';
    private const string METHOD_SEPARATOR = '::';
    private const string CALLING          = 'Calling %s()';
    private const string FORBIDDEN        = '%s is forbidden, %s.';
    private const string EMPTY_ENTRY      = 'The entry %s of extra.disallowedCalls names no functions nor classes (usages needs classes).';
    private const string UNKNOWN_USAGE    = 'The entry %s of extra.disallowedCalls has the usage %s, which is not one of PHPStan\'s ClassNameUsageLocation: %s.';

    /** The usages of a class an entry forbids when it lists none */
    private const array DEFAULT_USAGES = [ClassNameUsageLocation::INSTANTIATION, ClassNameUsageLocation::STATIC_METHOD_CALL];

    /** @var list<Normalized> the functions and classes in lower case, without a leading \; allowsOnly, those of an earlier entry it only allows */
    private array $disallowedCalls;

    /**
     * @param list<Disallowed> $disallowedCalls
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        array $disallowedCalls,
        private string $rootDir,
    ) {
        $entries = [];
        $earlier = [];
        foreach ($disallowedCalls as $call) {
            $entry = ['functions' => self::names($call['functions'] ?? []), 'classes' => self::names($call['classes'] ?? []), 'allowsOnly' => []] + $call;
            // An entry that names nothing would pass the schema and forbid nothing (a typo such as function: for functions:)
            if ([] === $entry['functions'] && [] === $entry['classes'] || isset($entry['usages']) && [] === $entry['classes']) {
                throw new \InvalidArgumentException(\sprintf(self::EMPTY_ENTRY, $entry['identifier']));
            }

            self::checkUsages($entry);

            $names = [...$entry['functions'], ...$entry['classes']];
            if ([] !== ($entry['allowIn'] ?? []) || null !== ($entry['allowWithArgument'] ?? null)) {
                $entry['allowsOnly'] = \array_values(\array_intersect($names, $earlier));
            }

            $entries[] = $entry;
            $earlier   = [...$earlier, ...$names];
        }

        $this->disallowedCalls = $entries;
    }

    /**
     * @param list<string> $names
     *
     * @return list<string>
     */
    private static function names(array $names): array
    {
        return \array_map(static fn (string $name): string => \strtolower(\ltrim($name, '\\')), $names);
    }

    /**
     * The function a name calls, in lower case: one the project does not have (dd() without symfony/var-dumper) is
     * still the one it calls.
     */
    public function functionName(Name $name, Scope $scope): string
    {
        // Unknown: a fully qualified name is that function; a bare one falls back to the global function, as PHP does
        return \strtolower($this->reflectionProvider->resolveFunctionName($name, $scope) ?? ($name->isFullyQualified() ? $name->toString() : $name->getLast()));
    }

    /**
     * The function a string names ('exec', '\\Foo\\bar'), in lower case: always fully qualified, as PHP calls it.
     */
    private function functionNameFromString(string $name): string
    {
        return \strtolower(\ltrim($name, '\\'));
    }

    /**
     * The functions a string or a variable names, when PHPStan knows its value ('Foo::bar' is a method, not checked).
     *
     * @param FuncCall|null $call the call, to look at its arguments; null for a callable, which has none
     *
     * @return list<IdentifierRuleError>
     */
    public function namedBy(Expr $expression, ?FuncCall $call, Scope $scope): array
    {
        $errors = [];
        foreach ($scope->getType($expression)->getConstantStrings() as $string) {
            if (!\str_contains($string->getValue(), self::METHOD_SEPARATOR)) {
                $errors = [...$errors, ...$this->errors($this->functionNameFromString($string->getValue()), $call, $scope)];
            }
        }

        return $errors;
    }

    /**
     * @param FuncCall|null $call the call, to look at its arguments; null for a callable, which has none
     *
     * @return list<IdentifierRuleError>
     */
    public function errors(string $function, ?FuncCall $call, Scope $scope): array
    {
        $function = \strtolower($function);
        $entry    = $this->forbidding('functions', [$function], null, $call, $scope);

        return null === $entry ? [] : [
            RuleErrorBuilder::message(\sprintf(self::FORBIDDEN, \sprintf(self::CALLING, $function), $entry['message']))
                ->identifier($entry['identifier'])
                ->build(),
        ];
    }

    /**
     * The entry that forbids this usage of the class, of a parent of it or of an interface it implements, and the class
     * of the entry it is: new \DateTimeImmutable() with classes: [DateTimeImmutable], or new Carbon() with [DateTime].
     *
     * @return array{message: string, identifier: string, class: string}|null
     */
    public function forbiddenClassUsage(ClassReflection $class, string $usage, Scope $scope): ?array
    {
        $ancestors = [];
        foreach ($class->getAncestors() as $ancestor) {
            $ancestors[\strtolower($ancestor->getName())] = $ancestor->getName();
        }

        $entry = $this->forbidding('classes', \array_keys($ancestors), $usage, null, $scope);
        if (null === $entry) {
            return null;
        }

        $matched = \array_values(\array_intersect(\array_keys($ancestors), $entry['classes']))[0];

        return ['message' => $entry['message'], 'identifier' => $entry['identifier'], 'class' => $ancestors[$matched]];
    }

    /**
     * The first entry that applies here and forbids one of the names (in that usage of a class), unless an entry of
     * theirs allows it.
     *
     * @param 'classes'|'functions' $kind
     * @param list<string>          $names in lower case
     *
     * @return Normalized|null
     */
    private function forbidding(string $kind, array $names, ?string $usage, ?FuncCall $call, Scope $scope): ?array
    {
        // Code in a trait is in the trait's file, not in that of the class that uses it
        $file       = $scope->getTraitReflection()?->getFileName() ?? $scope->getFile();
        $entries    = \array_values(\array_filter($this->disallowedCalls, fn (array $entry): bool => [] !== \array_intersect($names, $entry[$kind]) && $this->appliesIn($entry, $file)));
        $forbidding = \array_values(\array_filter(
            $entries,
            static fn (array $entry): bool => [] !== \array_diff(\array_intersect($names, $entry[$kind]), $entry['allowsOnly'])
                && (null === $usage || \in_array($usage, $entry['usages'] ?? self::DEFAULT_USAGES, true)),
        ));
        if ([] === $forbidding || \array_any($entries, fn (array $entry): bool => $this->isAllowed($entry, $file, $call, $scope))) {
            return null;
        }

        return $forbidding[0];
    }

    /**
     * @param Normalized $entry
     */
    private static function checkUsages(array $entry): void
    {
        $known = \array_values(new \ReflectionClass(ClassNameUsageLocation::class)->getConstants());
        foreach ($entry['usages'] ?? [] as $usage) {
            if (!\in_array($usage, $known, true)) {
                throw new \InvalidArgumentException(\sprintf(self::UNKNOWN_USAGE, $entry['identifier'], $usage, \implode(', ', $known)));
            }
        }
    }

    /**
     * Everywhere, or only in the paths of its disallowIn.
     *
     * @param Normalized $entry
     */
    private function appliesIn(array $entry, string $file): bool
    {
        $disallowIn = $entry['disallowIn'] ?? [];

        return [] === $disallowIn || \array_any($disallowIn, fn (string $path): bool => $this->isInPath($file, $path));
    }

    /**
     * @param Normalized $entry
     */
    private function isAllowed(array $entry, string $file, ?FuncCall $call, Scope $scope): bool
    {
        if (\array_any($entry['allowIn'] ?? [], fn (string $path): bool => $this->isInPath($file, $path))) {
            return true;
        }

        $allowance = $entry['allowWithArgument'] ?? null;
        if (null === $allowance || null === $call) {
            return false;
        }

        $argument = $this->argument($call, $allowance['position'], $allowance['name']);
        $type     = null === $argument ? null : $this->allowedType($scope->getType($argument->value), $allowance['key'] ?? null);
        if (null === $type) {
            return false;
        }

        $value    = $allowance['value'] ?? null;
        $notValue = $allowance['notValue'] ?? null;
        if (null !== $value) {
            return [$value] === $type->getConstantScalarValues();
        }

        return null === $notValue || $type->isSuperTypeOf(ConstantTypeHelper::getTypeFromValue($notValue))->no();
    }

    /**
     * The argument's type, or that of its key when the allowance names one: null when the array may lack it.
     */
    private function allowedType(Type $type, ?string $key): ?Type
    {
        if (null === $key) {
            return $type;
        }

        $offset = new ConstantStringType($key);

        return $type->hasOffsetValueType($offset)->yes() ? $type->getOffsetValueType($offset) : null;
    }

    /**
     * A file, a folder (with what it holds) or a glob, relative to the project's root (also with ../) or absolute; a
     * symlink matches its target.
     */
    private function isInPath(string $file, string $path): bool
    {
        $path = \str_starts_with($path, '/') ? $path : $this->rootDir . '/' . \preg_replace(self::CURRENT_DIR, '', $path);
        if (false !== \strpbrk($path, self::GLOB_CHARACTERS)) {
            // Also with the real paths, so a symlink on either side matches as it does for a folder
            return \fnmatch($path, $file) || \fnmatch($this->realGlob($path), \realpath($file) ?: $file);
        }

        // The real paths, so ../ and symlinks on either side match the same file
        $path = \rtrim(\realpath($path) ?: $path, '/');
        $file = \realpath($file) ?: $file;

        return $file === $path || \str_starts_with($file, $path . '/');
    }

    /**
     * The glob with the folder before its first wildcard as its real path: /project/link/*.php is /project/real/*.php.
     */
    private function realGlob(string $glob): string
    {
        $prefix = \substr($glob, 0, \strcspn($glob, self::GLOB_CHARACTERS));
        $folder = \str_ends_with($prefix, '/') ? \rtrim($prefix, '/') : \dirname($prefix);
        $real   = \realpath($folder);

        return false === $real ? $glob : $real . \substr($glob, \strlen($folder));
    }

    private function argument(FuncCall $call, int $position, string $name): ?Arg
    {
        foreach ($call->getArgs() as $index => $argument) {
            if (null !== $argument->name ? $name === $argument->name->toString() : !$argument->unpack && $position - 1 === $index) {
                return $argument;
            }
        }

        return null;
    }
}
