<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use PhpParser\Comment;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Throw_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Catch_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Nop;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * A caught exception is not lost: a catch with nothing in it says in a comment why the exception is ignored
 * (extra.emptyCatch), and a new exception thrown from a catch, with new or a static factory, gets the caught one as its
 * previous when it takes it, so its message and trace stay (extra.previousException): directly, or inside another
 * exception created with it in the catch. Only the catch's own throws count:
 * not those of a nested catch, which has its own exception, nor those of a closure or a class declared in it.
 *
 * @implements Rule<Catch_>
 */
final readonly class CaughtExceptionRule implements Rule
{
    private const string EMPTY_CATCH    = 'extra.emptyCatch';
    private const string PREVIOUS       = 'extra.previousException';
    private const string TYPE_SEPARATOR = '|';
    private const string COMMENT_MARKS  = '#^\s*(?://+|\#+|/\*+|\*+/?)|\*+/\s*$#m';

    private NodeFinder $nodeFinder;

    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private bool $emptyCatch,
        private bool $previousException,
    ) {
        $this->nodeFinder = new NodeFinder();
    }

    #[\Override]
    public function getNodeType(): string
    {
        return Catch_::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $caught = \implode(self::TYPE_SEPARATOR, \array_map(static fn (Name $type): string => $type->toString(), $node->types));
        if ($this->emptyCatch && $this->isEmpty($node)) {
            return [
                RuleErrorBuilder::message(\sprintf('The catch of %s swallows the exception: rethrow it, handle it, or say in a comment why it is ignored.', $caught))
                    ->identifier(self::EMPTY_CATCH)
                    ->build(),
            ];
        }

        if (!$this->previousException) {
            return [];
        }

        $variable   = $node->var instanceof Variable && \is_string($node->var->name) ? $node->var->name : null;
        $carriers   = null === $variable ? [] : $this->carriers($node, $variable);
        $caughtType = TypeCombinator::union(...\array_map(static fn (Name $type): Type => new ObjectType($type->toString()), $node->types));
        $errors     = [];
        foreach ($this->ownThrows($node->stmts) as $throw) {
            $error = $this->previousNotPassed($throw, $variable, $carriers, $caught, $caughtType, $scope);
            if (null !== $error) {
                $errors[] = $error;
            }
        }

        return $errors;
    }

    /**
     * Nothing in it, not even a comment with some text.
     */
    private function isEmpty(Catch_ $catch): bool
    {
        foreach ($catch->stmts as $statement) {
            if (!$statement instanceof Nop || \array_any($statement->getComments(), $this->hasText(...))) {
                return false;
            }
        }

        return true;
    }

    private function hasText(Comment $comment): bool
    {
        return '' !== \trim((string) \preg_replace(self::COMMENT_MARKS, '', $comment->getText()));
    }

    /**
     * @param array<Node> $nodes
     *
     * @return list<Throw_> the throws in them, but not in a nested catch, closure, function or class
     */
    private function ownThrows(array $nodes): array
    {
        $visitor = new class extends NodeVisitorAbstract {
            /** @var list<Throw_> */
            public array $throws = [];

            #[\Override]
            public function enterNode(Node $node): ?int
            {
                if ($node instanceof Catch_ || $node instanceof FunctionLike || $node instanceof ClassLike) {
                    return NodeVisitor::DONT_TRAVERSE_CURRENT_AND_CHILDREN;
                }

                if ($node instanceof Throw_) {
                    $this->throws[] = $node;
                }

                return null;
            }
        };
        new NodeTraverser($visitor)->traverse($nodes);

        return $visitor->throws;
    }

    /**
     * The variables that hold the caught exception, in the catch's statements: the caught one, a copy of it
     * ($previous = $exception) and an exception created with it ($wrapped = Foo::because('...', $exception)), not its message.
     *
     * @return array<string, true>
     */
    private function carriers(Catch_ $catch, string $variable): array
    {
        $carriers = [$variable => true];
        foreach ($this->nodeFinder->findInstanceOf($catch->stmts, Assign::class) as $assign) {
            if ($assign->var instanceof Variable && \is_string($assign->var->name)
                && (($assign->expr instanceof Variable && \is_string($assign->expr->name) && isset($carriers[$assign->expr->name])) || $this->passes($assign->expr, $carriers))) {
                $carriers[$assign->var->name] = true;
            }
        }

        return $carriers;
    }

    /**
     * @param array<string, true> $carriers
     */
    private function previousNotPassed(Throw_ $throw, ?string $variable, array $carriers, string $caught, Type $caughtType, Scope $scope): ?IdentifierRuleError
    {
        $thrown = $throw->expr;
        $class  = $this->thrownClass($thrown, $scope);
        $method = null === $class ? null : $this->creatingMethod($thrown, $class, $scope);
        if (null === $class || null === $method || $this->passes($thrown, $carriers) || !$this->takesPrevious($method, $caughtType)) {
            return null;
        }

        $message = null === $variable
            ? \sprintf('Catch the %s in a variable and pass it to %s as its previous exception.', $caught, $class)
            : \sprintf('Pass the caught %s to %s as its previous exception.', $caught, $class);

        return RuleErrorBuilder::message($message)
            ->identifier(self::PREVIOUS)
            ->line($throw->getStartLine())
            ->build();
    }

    /**
     * Foo in new Foo(...) or Foo::create(...), when the project has it.
     */
    private function thrownClass(Expr $thrown, Scope $scope): ?string
    {
        if (!($thrown instanceof New_ || $thrown instanceof StaticCall) || !$thrown->class instanceof Name) {
            return null;
        }

        $class = $scope->resolveName($thrown->class);

        return $this->reflectionProvider->hasClass($class) ? $class : null;
    }

    /**
     * The constructor of new Foo(...), or the static method of Foo::create(...).
     */
    private function creatingMethod(Expr $thrown, string $class, Scope $scope): ?ExtendedMethodReflection
    {
        $reflection = $this->reflectionProvider->getClass($class);
        if ($thrown instanceof New_) {
            return $reflection->hasConstructor() ? $reflection->getConstructor() : null;
        }

        if ($thrown instanceof StaticCall && $thrown->name instanceof Identifier && $reflection->hasMethod($thrown->name->toString())) {
            return $reflection->getMethod($thrown->name->toString(), $scope);
        }

        return null;
    }

    /**
     * A variable that holds the caught exception is one of its arguments, or an argument of a new, static or method call
     * inside them (one that wraps it): not only its message ($exception->getMessage()) nor a function that reads it.
     *
     * @param array<string, true> $carriers
     */
    private function passes(Expr $thrown, array $carriers): bool
    {
        if ((!$thrown instanceof New_ && !$thrown instanceof StaticCall) || $thrown->isFirstClassCallable()) {
            return false;
        }

        // The thrown exception's own arguments, and those of a new, static or method call inside them that wraps it, not
        // of a function that only reads it (get_class($exception), sprintf('%s', $exception))
        $calls = [$thrown, ...$this->nodeFinder->find($thrown->getArgs(), static fn (Node $node): bool => $node instanceof New_ || $node instanceof StaticCall || $node instanceof MethodCall)];
        foreach ($calls as $call) {
            if (!$call instanceof CallLike || $call->isFirstClassCallable()) {
                continue;
            }

            foreach ($call->getArgs() as $argument) {
                // An unpacked list may hold it: it cannot be told
                if ($argument->unpack || ($argument->value instanceof Variable && \is_string($argument->value->name) && isset($carriers[$argument->value->name]))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * One of its parameters takes a Throwable that the caught exception is: mixed or object do not count.
     */
    private function takesPrevious(ExtendedMethodReflection $method, Type $caughtType): bool
    {
        $throwable = new ObjectType(\Throwable::class);
        foreach ($method->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                $type = TypeCombinator::removeNull($parameter->getType());
                if ($throwable->isSuperTypeOf($type)->yes() && $type->isSuperTypeOf($caughtType)->yes()) {
                    return true;
                }
            }
        }

        return false;
    }
}
