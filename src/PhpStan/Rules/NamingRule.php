<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * The names the team's code follows: a class that extends or implements one of the $suffixes ends in its suffix
 * (\Throwable: Exception, the framework's controller: Controller), an interface in $interfaceSuffix (after that suffix:
 * ExceptionInterface, like Symfony's), a trait in $traitSuffix, and a class constant is in UPPER_CASE
 * ($uppercaseConstants), unless a parent, an interface or a trait names it. A null suffix is not checked, and a class of
 * $suffixes that does not exist is a non-ignorable error (a typo would turn its check off). When several classes of $suffixes
 * match, the closest one wins (a project's own base controller over the framework's), whatever their order; when they
 * are unrelated (an \Exception that is also a \JsonSerializable), it may end with any of them. An abstract
 * class needs no Abstract prefix.
 *
 * @implements Rule<ClassLike>
 */
final class NamingRule implements Rule
{
    private const string SUFFIX_IDENTIFIER        = 'extra.classSuffix';
    private const string CONSTANT_IDENTIFIER      = 'extra.constantCase';
    private const string CONFIGURATION_IDENTIFIER = 'extra.namingConfiguration';
    private const string CONSTANT_NAME            = '/^[A-Z][A-Z0-9_]*$/';

    /** @var list<array{ClassReflection, string}>|null the classes of with their suffix, checked once */
    private ?array $superclasses = null;

    /** @var array<string, bool> the classes of that do not exist => whether they are reported already */
    private array $missing = [];

    /**
     * @param array<string, string> $suffixes a class or interface => the suffix of what extends or implements it
     */
    public function __construct(
        private readonly ReflectionProvider $reflectionProvider,
        private readonly array $suffixes,
        private readonly ?string $interfaceSuffix,
        private readonly ?string $traitSuffix,
        private readonly bool $uppercaseConstants,
    ) {}

    #[\Override]
    public function getNodeType(): string
    {
        return ClassLike::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $name   = $node->namespacedName?->toString();
        $class  = null !== $name && $this->reflectionProvider->hasClass($name) ? $this->reflectionProvider->getClass($name) : null;
        $errors = $this->uppercaseConstants ? $this->constantErrors($node, $class) : [];
        if (null === $class || null === $node->name) {
            return $errors;
        }

        $suffixes = $this->expectedSuffixes($class);
        $errors   = [...$errors, ...$this->missingClassErrors($node)];
        if ([] !== $suffixes && !\array_any($suffixes, static fn (string $suffix): bool => \str_ends_with($node->name->toString(), $suffix))) {
            $errors[] = RuleErrorBuilder::message(\sprintf('%s should end with %s.', $name, \implode(' or ', $suffixes)))
                ->identifier(self::SUFFIX_IDENTIFIER)
                ->line($node->getStartLine())
                ->build();
        }

        return $errors;
    }

    /**
     * The suffixes it may end with: that of the closest class or interface of $suffixes it extends or implements, or of
     * each when it has several unrelated ones (a class that is both an \Exception and a \JsonSerializable may end with
     * either); an interface adds $interfaceSuffix, a trait takes $traitSuffix.
     *
     * @return list<string>
     */
    private function expectedSuffixes(ClassReflection $class): array
    {
        if ($class->isTrait()) {
            return null === $this->traitSuffix ? [] : [$this->traitSuffix];
        }

        $matches = [];
        foreach ($this->superclasses() as [$superclass, $superclassSuffix]) {
            if ($class->getName() !== $superclass->getName() && $class->is($superclass->getName())) {
                $matches[] = [$superclass, $superclassSuffix];
            }
        }

        // Only the closest: a match that another one extends is left out
        $suffixes = [];
        foreach ($matches as [$superclass, $suffix]) {
            if (!\array_any($matches, static fn (array $other): bool => $other[0] !== $superclass && $other[0]->is($superclass->getName()))) {
                $suffixes[] = $suffix;
            }
        }

        if ($class->isInterface()) {
            $interfaceSuffixes = \array_map(fn (string $suffix): string => $suffix . ($this->interfaceSuffix ?? ''), [] === $suffixes ? [''] : $suffixes);

            return \array_values(\array_filter(\array_unique($interfaceSuffixes), static fn (string $suffix): bool => '' !== $suffix));
        }

        return \array_values(\array_unique($suffixes));
    }

    /**
     * A class of $suffixes that does not exist, once: a typo would turn its check off without a word. Reported as an error
     * of the configuration, which cannot be ignored, on the first class analysed.
     *
     * @return list<IdentifierRuleError>
     */
    private function missingClassErrors(ClassLike $node): array
    {
        $errors = [];
        foreach ($this->missing as $superclass => $reported) {
            if ($reported) {
                continue;
            }

            $this->missing[$superclass] = true;
            $errors[]                   = RuleErrorBuilder::message(\sprintf('extra.naming.suffixes names %s, which does not exist: correct it in the PHPStan configuration.', $superclass))
                ->identifier(self::CONFIGURATION_IDENTIFIER)
                ->line($node->getStartLine())
                ->nonIgnorable()
                ->build();
        }

        return $errors;
    }

    /**
     * @return list<array{ClassReflection, string}>
     */
    private function superclasses(): array
    {
        if (null !== $this->superclasses) {
            return $this->superclasses;
        }

        $superclasses = [];
        foreach ($this->suffixes as $superclass => $suffix) {
            $superclass = \ltrim($superclass, '\\');
            if (!$this->reflectionProvider->hasClass($superclass)) {
                $this->missing[$superclass] ??= false;

                continue;
            }

            $superclasses[] = [$this->reflectionProvider->getClass($superclass), $suffix];
        }

        return $this->superclasses = $superclasses;
    }

    /**
     * A constant that a parent, an interface or a trait declares keeps the name they give it.
     *
     * @return list<IdentifierRuleError>
     */
    private function constantErrors(ClassLike $node, ?ClassReflection $class): array
    {
        $inherited = null === $class ? [] : [...$class->getParents(), ...\array_values($class->getInterfaces()), ...\array_values($class->getTraits(true))];
        $errors    = [];
        foreach ($node->getConstants() as $classConst) {
            foreach ($classConst->consts as $const) {
                $constant = $const->name->toString();
                if (1 !== \preg_match(self::CONSTANT_NAME, $constant) && !\array_any($inherited, static fn (ClassReflection $parent): bool => $parent->hasConstant($constant))) {
                    $errors[] = RuleErrorBuilder::message(\sprintf('Constant %s should be in UPPER_CASE.', $constant))
                        ->identifier(self::CONSTANT_IDENTIFIER)
                        ->line($const->getStartLine())
                        ->build();
                }
            }
        }

        return $errors;
    }
}
