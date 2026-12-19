<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Properties;

use Kibanly\CodingStandard\PhpStan\ClassLikeParser;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Return_;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor;
use PhpParser\NodeVisitorAbstract;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedPropertyReflection;
use PHPStan\Rules\Properties\ReadWritePropertiesExtension;

/**
 * A property that a static method of its class, or of a trait it uses, assigns on a new instance of the class that it
 * returns is initialized: the named constructor of a value object or an entity with an empty private constructor
 * ($name = new static(); $name->value = $value; return $name;), also on one that another of its static methods
 * creates ($key = self::fromString($dni); $key->preferredForm = $form; return $key;). Only the statements that always
 * run count, not an assignment inside an if or a loop, nor a method with another return inside them.
 *
 * Every method that returns a new instance, static or not (return new self();), must assign it, no method may create
 * one any other way (in a closure, a ternary, an if, a yield), and the constructor
 * must be private, or protected in a final class: a child of a class with a protected one usually adds a public one,
 * which would leave them unassigned. A child may also declare a public constructor over a private one, but that is
 * rare, and requiring a final class would report nearly every value object with a named constructor. A property of a
 * parent class that a child's static method assigns is not: PHPStan checks the parent, which does not know its
 * children.
 */
final class StaticConstructorPropertiesExtension implements ReadWritePropertiesExtension
{
    private const string PARENT = 'parent';

    private readonly NodeFinder $nodeFinder;

    /** @var array<string, array<string, true>> the properties its static methods initialize, by class */
    private array $initialized = [];

    public function __construct(private readonly ClassLikeParser $classLikeParser)
    {
        $this->nodeFinder = new NodeFinder();
    }

    #[\Override]
    public function isAlwaysRead(ExtendedPropertyReflection $property, string $propertyName): bool
    {
        return false;
    }

    #[\Override]
    public function isAlwaysWritten(ExtendedPropertyReflection $property, string $propertyName): bool
    {
        return false;
    }

    #[\Override]
    public function isInitialized(ExtendedPropertyReflection $property, string $propertyName): bool
    {
        $class = $property->getDeclaringClass();
        $this->initialized[$class->getName()] ??= $this->initializedProperties($class);

        return isset($this->initialized[$class->getName()][$propertyName]);
    }

    /**
     * Those that every method returning a new instance assigns, when only the class can create one.
     *
     * @return array<string, true>
     */
    private function initializedProperties(ClassReflection $class): array
    {
        if (!$this->onlyItCreatesInstances($class)) {
            return [];
        }

        $methods = [];
        foreach ([$class, ...$this->traits($class)] as $classLike) {
            foreach ($this->methods($classLike) as $method) {
                $methods[$method->name->toLowerString()] ??= $method;
            }
        }

        $assignedByEach = [];
        foreach ($methods as $method) {
            $assigned = $this->propertiesAssignedOnNewInstance($method, $class, $methods, []);
            if (null !== $assigned) {
                $assignedByEach[] = $assigned;
            }
        }

        return [] === $assignedByEach ? [] : \array_intersect_key(...$assignedByEach);
    }

    /**
     * A private constructor, or a protected one in a final class.
     */
    private function onlyItCreatesInstances(ClassReflection $class): bool
    {
        if (!$class->hasConstructor()) {
            return false;
        }

        $constructor = $class->getConstructor();

        return $constructor->isPrivate() || !$constructor->isPublic() && $class->isFinal();
    }

    /**
     * @return list<ClassReflection> its traits and theirs
     */
    private function traits(ClassReflection $classLike): array
    {
        $traits = [];
        foreach ($classLike->getTraits() as $trait) {
            $traits = [...$traits, $trait, ...$this->traits($trait)];
        }

        return $traits;
    }

    /**
     * @return list<ClassMethod>
     */
    private function methods(ClassReflection $classLike): array
    {
        $file = $classLike->getFileName();

        return (null === $file ? null : $this->classLikeParser->declaration($file, $classLike->getName()))?->getMethods() ?? [];
    }

    /**
     * The properties assigned on the instance it returns, in statements that always run: not inside an if or a loop;
     * null when it does not return a new instance of the class (it returns another factory's, or something else).
     *
     * @param array<string, ClassMethod> $methods  the methods of the class and its traits, by lower-case name
     * @param array<string, true>        $visiting the methods on the way here, so a factory that calls itself ends
     *
     * @return array<string, true>|null
     */
    private function propertiesAssignedOnNewInstance(ClassMethod $method, ClassReflection $class, array $methods, array $visiting): ?array
    {
        $visiting[$method->name->toLowerString()] = true;
        $statements                               = $method->stmts ?? [];
        $assigned                                 = $this->assignedOnReturnedInstance($statements, $class, $methods, $visiting);
        // Every new of the class, also in a closure, a ternary, a match or a yield, and those the factory follows
        $news     = \count(\array_filter($this->nodeFinder->findInstanceOf($statements, New_::class), fn (New_ $new): bool => $this->isNewInstanceOf($new, $class)));
        $returned = $this->returnedVariable($statements);
        $tracked  = \count(\array_filter($statements, fn (Node\Stmt $statement): bool => $this->isTrackedNew($statement, $class, $returned)));
        if (null === $assigned) {
            // A method that is no factory does not count, unless it creates an instance some other way
            return $news > 0 ? [] : null;
        }

        // Another exit inside an if, a loop or a try may return the instance before its properties are assigned, and
        // another new may create one they are not assigned on
        return [] === $this->nestedReturns($statements) && $news === $tracked ? $assigned : [];
    }

    /**
     * A new of the class the factory follows, among its own statements: return new self(); or the new assigned to the
     * variable it returns ($name = new self(); ... return $name;), not one assigned to a property or another variable.
     */
    private function isTrackedNew(Node\Stmt $statement, ClassReflection $class, ?string $returned): bool
    {
        $expression = match (true) {
            $statement instanceof Expression && $statement->expr instanceof Assign && $statement->expr->var instanceof Variable
                && null !== $returned && $returned === $statement->expr->var->name => $statement->expr->expr,
            $statement instanceof Return_                                          => $statement->expr,
            default                                                                => null,
        };

        return $expression instanceof New_ && $this->isNewInstanceOf($expression, $class);
    }

    /**
     * The variable its first own return gives back, if it returns one: $name in return $name;.
     *
     * @param array<Node\Stmt> $statements
     */
    private function returnedVariable(array $statements): ?string
    {
        foreach ($statements as $statement) {
            if ($statement instanceof Return_) {
                return $statement->expr instanceof Variable && \is_string($statement->expr->name) ? $statement->expr->name : null;
            }
        }

        return null;
    }

    /**
     * The properties assigned on the new instance its last statement returns; null when it returns none.
     *
     * @param array<Node\Stmt>           $statements
     * @param array<string, ClassMethod> $methods
     * @param array<string, true>        $visiting
     *
     * @return array<string, true>|null
     */
    private function assignedOnReturnedInstance(array $statements, ClassReflection $class, array $methods, array $visiting): ?array
    {
        $instances  = [];
        $properties = [];
        foreach ($statements as $statement) {
            if ($statement instanceof Return_) {
                return match (true) {
                    $statement->expr instanceof Variable && \is_string($statement->expr->name) && isset($instances[$statement->expr->name]) => $properties[$statement->expr->name] ?? [],
                    null !== $statement->expr && $statement->expr instanceof New_ && $this->isNewInstanceOf($statement->expr, $class)       => [],
                    default                                                                                                                 => null,
                };
            }

            $assignment = $statement instanceof Expression ? $statement->expr : null;
            if (!$assignment instanceof Assign) {
                continue;
            }

            if ($assignment->var instanceof Variable && \is_string($assignment->var->name) && $this->isNewInstanceOf($assignment->expr, $class)) {
                // A new instance in the same variable starts again, with what the static method that creates it assigns
                $instances[$assignment->var->name]  = true;
                $properties[$assignment->var->name] = $this->assignedByFactory($assignment->expr, $class, $methods, $visiting);
            }

            $target = $assignment->var;
            if ($target instanceof PropertyFetch && $target->var instanceof Variable && \is_string($target->var->name)
                && isset($instances[$target->var->name]) && $target->name instanceof Identifier) {
                $properties[$target->var->name][$target->name->toString()] = true;
            }
        }

        return null;
    }

    /**
     * What another static method of the class assigns on the instance it returns (self::fromString(...)), none for new.
     *
     * @param array<string, ClassMethod> $methods
     * @param array<string, true>        $visiting
     *
     * @return array<string, true>
     */
    private function assignedByFactory(Expr $expression, ClassReflection $class, array $methods, array $visiting): array
    {
        if (!$expression instanceof StaticCall || !$expression->name instanceof Identifier) {
            return [];
        }

        $name = $expression->name->toLowerString();
        if (!isset($methods[$name]) || isset($visiting[$name])) {
            return [];
        }

        return $this->propertiesAssignedOnNewInstance($methods[$name], $class, $methods, $visiting) ?? [];
    }

    /**
     * The returns of a variable or of a new object inside a nested statement (an if, a loop, a try), not those of a
     * closure or a class declared there.
     *
     * @param array<Node\Stmt> $statements
     *
     * @return list<Return_>
     */
    private function nestedReturns(array $statements): array
    {
        $returns = [];
        foreach ($statements as $statement) {
            if (!$statement instanceof Return_) {
                $returns = [...$returns, ...$this->ownReturns($statement)];
            }
        }

        return \array_values(\array_filter($returns, static fn (Return_ $return): bool => $return->expr instanceof Variable || $return->expr instanceof New_));
    }

    /**
     * @return list<Return_>
     */
    private function ownReturns(Node $node): array
    {
        $visitor = new class extends NodeVisitorAbstract {
            /** @var list<Return_> */
            public array $returns = [];

            #[\Override]
            public function enterNode(Node $node): ?int
            {
                if ($node instanceof Node\FunctionLike || $node instanceof Node\Stmt\ClassLike) {
                    return NodeVisitor::DONT_TRAVERSE_CURRENT_AND_CHILDREN;
                }

                if ($node instanceof Return_) {
                    $this->returns[] = $node;
                }

                return null;
            }
        };
        new NodeTraverser($visitor)->traverse([$node]);

        return $visitor->returns;
    }

    /**
     * new static(), new self() or new Foo() in Foo, or another of its static methods: self::fromString(...).
     */
    private function isNewInstanceOf(Expr $expression, ClassReflection $class): bool
    {
        if (!($expression instanceof New_ || $expression instanceof StaticCall) || !$expression->class instanceof Name) {
            return false;
        }

        $name = $expression->class;
        if ($name->isSpecialClassName()) {
            return self::PARENT !== $name->toLowerString();
        }

        // Class names are case-insensitive: new order() in Order is still Order (PHPStan reports the case apart)
        return $name->toLowerString() === \strtolower($class->getName());
    }
}
