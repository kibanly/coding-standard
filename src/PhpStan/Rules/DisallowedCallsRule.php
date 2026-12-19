<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\Eval_;
use PhpParser\Node\Expr\Exit_;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Reflection\ParametersAcceptor;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * A call of a function extra.disallowedCalls forbids (DisallowedCallsChecker): by its name, through a string or a variable that
 * holds it ($run = 'exec'; $run(...)), or with its name passed where a function, a method or a constructor takes a callable
 * (array_map('var_dump', ...), call_user_func('exec', ...), $list->map('var_dump'), Closure::fromCallable('exec')); and
 * eval, die and exit. The classes it forbids are DisallowedClassesExtension's.
 *
 * @implements Rule<Expr>
 */
final readonly class DisallowedCallsRule implements Rule
{
    private const string EVAL = 'eval';
    private const string DIE  = 'die';
    private const string EXIT = 'exit';

    public function __construct(
        private DisallowedCallsChecker $disallowedCalls,
        private ReflectionProvider $reflectionProvider,
    ) {}

    #[\Override]
    public function getNodeType(): string
    {
        return Expr::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof Eval_) {
            return $this->disallowedCalls->errors(self::EVAL, null, $scope);
        }

        if ($node instanceof Exit_) {
            return $this->disallowedCalls->errors(Exit_::KIND_DIE === $node->getAttribute('kind') ? self::DIE : self::EXIT, null, $scope);
        }

        // A first-class callable (exec(...), $list->map(...)) has no arguments: DisallowedCallablesRule checks it
        if (!$node instanceof CallLike || $node->isFirstClassCallable()) {
            return [];
        }

        if ($node instanceof FuncCall && !$node->name instanceof Name) {
            return $this->disallowedCalls->namedBy($node->name, $node, $scope);
        }

        $errors = $node instanceof FuncCall && $node->name instanceof Name
            ? $this->disallowedCalls->errors($this->disallowedCalls->functionName($node->name, $scope), $node, $scope)
            : [];

        return [...$errors, ...$this->callableArguments($node, $scope)];
    }

    /**
     * The functions named in the arguments that the called function, method or constructor takes as callables
     * ($list->map('var_dump'), Closure::fromCallable('exec')): a parameter that only may be one (string, mixed) does not
     * count, or function_exists('dd') or in_array('exec', ...) would be calls.
     *
     * @return list<IdentifierRuleError>
     */
    private function callableArguments(CallLike $call, Scope $scope): array
    {
        $variants = $this->variants($call, $scope);
        if (null === $variants) {
            return [];
        }

        $parameters = ParametersAcceptorSelector::selectFromArgs($scope, $call->getArgs(), ...$variants)->getParameters();
        $errors     = [];
        foreach (\array_values($call->getArgs()) as $index => $argument) {
            $parameter = $this->parameter($argument, $index, $parameters);
            if (null !== $parameter && TypeCombinator::removeNull($parameter->getType())->isCallable()->yes()) {
                $errors = [...$errors, ...$this->disallowedCalls->namedBy($argument->value, null, $scope)];
            }
        }

        return $errors;
    }

    /**
     * The variants of what it calls, and those for named arguments: null when PHPStan does not know it.
     *
     * @return array{list<ParametersAcceptor>, list<ParametersAcceptor>|null}|null
     */
    private function variants(CallLike $call, Scope $scope): ?array
    {
        $reflection = match (true) {
            $call instanceof FuncCall => $call->name instanceof Name && $this->reflectionProvider->hasFunction($call->name, $scope) ? $this->reflectionProvider->getFunction($call->name, $scope) : null,
            $call instanceof New_     => $this->constructor($call, $scope),
            // PHPStan analyses $a?->b() as $a->b() too: its MethodCall is enough
            $call instanceof MethodCall => $this->method($scope->getType($call->var), $call->name, $scope),
            $call instanceof StaticCall => $this->method($call->class instanceof Name ? $scope->resolveTypeByName($call->class) : $scope->getType($call->class), $call->name, $scope),
            default                     => null,
        };

        return null === $reflection ? null : [$reflection->getVariants(), $reflection->getNamedArgumentsVariants()];
    }

    /**
     * The constructor of the class it creates, as PHPStan types it: new Foo(...), an anonymous class or new $class(...).
     */
    private function constructor(New_ $new, Scope $scope): ?ExtendedMethodReflection
    {
        $classes = $scope->getType($new)->getObjectClassReflections();

        return 1 === \count($classes) && $classes[0]->hasConstructor() ? $classes[0]->getConstructor() : null;
    }

    private function method(Type $type, Identifier|Expr $name, Scope $scope): ?ExtendedMethodReflection
    {
        if (!$name instanceof Identifier || !$type->hasMethod($name->toString())->yes()) {
            return null;
        }

        return $scope->getMethodReflection($type, $name->toString());
    }

    /**
     * @param list<ParameterReflection> $parameters
     */
    private function parameter(Arg $argument, int $index, array $parameters): ?ParameterReflection
    {
        if (null !== $argument->name) {
            foreach ($parameters as $parameter) {
                if ($argument->name->toString() === $parameter->getName()) {
                    return $parameter;
                }
            }

            return null;
        }

        $last = \array_last($parameters);

        return $parameters[$index] ?? (null !== $last && $last->isVariadic() ? $last : null);
    }
}
