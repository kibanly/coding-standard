<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use Doctrine\Common\Collections\Collection;
use Kibanly\CodingStandard\PhpStan\ClassLikeParser;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\ClassPropertiesNode;
use PHPStan\Node\ClassPropertyNode;
use PHPStan\Node\Property\PropertyWrite;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A private property that only its constructor assigns is readonly (extra.readonlyProperty): a promoted one that nothing
 * else writes, or one the constructor assigns once with = on $this, in its own statements (not in a loop nor a closure).
 * Any other write keeps it mutable: in another method or a static factory, on a clone, with ++ or .=, through an offset
 * of an array, by reference (=&, a foreach by reference, a destructuring by reference, a function that returns it by
 * reference, a promoted parameter by reference), by a dynamic name on $this, or unset(). A write through an offset of an
 * \ArrayAccess object is not one: it does not reassign the property; nor one on an object of another class. A Doctrine
 * Collection, a #[ORM\Version] field and a column the database generates are not reported: the ORM writes them again,
 * which fails on a readonly property (with XML mapping, PHPStan cannot see it: ignore it with its reason). Nor a class
 * that calls its own constructor again, nor an anonymous class. The code of the traits the class uses counts as its own:
 * an unset(), a reference or a call of the constructor there. A final class whose properties all are or would be
 * readonly is reported once as a class instead (extra.readonlyClass).
 *
 * @implements Rule<ClassPropertiesNode>
 */
final readonly class ReadonlyPropertyRule implements Rule
{
    private const string IDENTIFIER       = 'extra.readonlyProperty';
    private const string CLASS_IDENTIFIER = 'extra.readonlyClass';
    private const string CONSTRUCTOR      = '__construct';
    private const string THIS             = 'this';
    private const string DOCTRINE_VERSION = 'Doctrine\\ORM\\Mapping\\Version';
    private const string DOCTRINE_COLUMN  = 'Doctrine\\ORM\\Mapping\\Column';

    private NodeFinder $nodeFinder;

    public function __construct(
        private bool $enabled,
        private ClassLikeParser $classLikeParser
    ) {
        $this->nodeFinder = new NodeFinder();
    }

    #[\Override]
    public function getNodeType(): string
    {
        return ClassPropertiesNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClass();
        if (!$this->enabled || !$class instanceof Class_ || $class->isReadonly() || $class->isAnonymous()) {
            return [];
        }

        // The code of the traits it uses too: an unset() or a reference there would break a readonly property as well
        $statements = [...$class->stmts, ...$this->traitStatements($node->getClassReflection())];
        if ($this->callsItsConstructorAgain($statements)) {
            return [];
        }

        $candidates = [];
        foreach ($node->getProperties() as $property) {
            if ($this->canBeReadonly($property)) {
                $candidates[$property->getName()] = $property;
            }
        }

        $className = $node->getClassReflection()->getName();
        $writes    = [];
        foreach ($node->getPropertyUsages() as $usage) {
            if (!$usage instanceof PropertyWrite || $usage->isViaOffsetAccess()) {
                continue;
            }

            $fetch = $usage->getFetch();
            if (!$this->isOnThisClass($usage, $className)) {
                continue;
            }

            $name = $fetch->name;
            if (!$name instanceof Identifier) {
                return [];
            }

            $writes[$name->toString()][] = $usage;
        }

        foreach ([...$this->unsetProperties($statements), ...$this->referencedProperties($statements), ...$this->byReferenceParameters($class)] as $name) {
            unset($candidates[$name]);
        }

        $constructor = $class->getMethod(self::CONSTRUCTOR);
        $readonly    = [];
        foreach ($candidates as $name => $property) {
            if ($this->isOnlyAssignedInConstructor($property, $writes[$name] ?? [], $constructor, $className)) {
                $readonly[$name] = $property;
            }
        }

        if ($this->canBeReadonlyClass($class, $node, $readonly)) {
            return [
                RuleErrorBuilder::message(\sprintf('Class %s has only readonly properties: make the class readonly.', $className))
                    ->identifier(self::CLASS_IDENTIFIER)
                    ->line($class->name?->getStartLine() ?? $class->getStartLine())
                    ->build(),
            ];
        }

        $errors = [];
        foreach ($readonly as $name => $property) {
            $errors[] = RuleErrorBuilder::message(\sprintf('Property %s::$%s is only assigned in the constructor: make it readonly.', $className, $name))
                ->identifier(self::IDENTIFIER)
                ->line($property->getStartLine())
                ->build();
        }

        return $errors;
    }

    /**
     * A final class whose properties are all readonly, or all would be with the errors above, and none static: as a
     * readonly class it says so once and takes no dynamic property. Not one that extends another class (a readonly class
     * cannot extend one that is not, and the child of a readonly class is readonly already), nor one with
     * #[\AllowDynamicProperties]. The properties of its traits count: a readonly class cannot use a trait with a
     * property that is not readonly.
     *
     * @param array<string, ClassPropertyNode> $readonly
     */
    private function canBeReadonlyClass(Class_ $class, ClassPropertiesNode $node, array $readonly): bool
    {
        $reflection = $node->getClassReflection();
        if (!$class->isFinal() || null !== $class->extends || [] === $node->getProperties()
            || [] !== $reflection->getNativeReflection()->getAttributes(\AllowDynamicProperties::class)) {
            return false;
        }

        foreach ($node->getProperties() as $property) {
            if ($property->isStatic() || (!$property->isReadOnly() && !isset($readonly[$property->getName()]))) {
                return false;
            }
        }

        return true;
    }

    private function canBeReadonly(ClassPropertyNode $property): bool
    {
        if (!$property->isPrivate() || $property->isStatic() || $property->isReadOnly() || $property->isDeclaredInTrait()
            || $property->isPromotedFromTrait() || $property->hasHooks() || null === $property->getNativeType()) {
            return false;
        }

        if (!$property->isPromoted() && null !== $property->getDefault()) {
            return false;
        }

        return !$this->isDoctrineCollection($property) && !$this->isWrittenBackByDoctrine($property);
    }

    /**
     * A version field, or a column the database generates, which the ORM writes again after a flush or a refresh.
     */
    private function isWrittenBackByDoctrine(ClassPropertyNode $property): bool
    {
        $native = $property->getClassReflection()->getNativeReflection();
        if (!$native->hasProperty($property->getName())) {
            return false;
        }

        foreach ($native->getProperty($property->getName())->getAttributes() as $attribute) {
            if (self::DOCTRINE_VERSION === $attribute->getName()
                || (self::DOCTRINE_COLUMN === $attribute->getName() && null !== ($attribute->getArguments()['generated'] ?? null))) {
                return true;
            }
        }

        return false;
    }

    private function isDoctrineCollection(ClassPropertyNode $property): bool
    {
        foreach ($property->getNativeType()?->getObjectClassReflections() ?? [] as $class) {
            if (Collection::class === $class->getName() || $class->implementsInterface(Collection::class)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<PropertyWrite> $writes
     */
    private function isOnlyAssignedInConstructor(ClassPropertyNode $property, array $writes, ?ClassMethod $constructor, string $className): bool
    {
        if (1 !== \count($writes) || null === $constructor) {
            return false;
        }

        if ($property->isPromoted()) {
            return $writes[0]->isPromotedPropertyWrite();
        }

        return $this->isInConstructor($writes[0], $className) && $this->isAssignedOnceInConstructor($constructor, $property->getName());
    }

    private function isInConstructor(PropertyWrite $write, string $className): bool
    {
        $function = $write->getScope()->getFunction();
        $fetch    = $write->getFetch();

        return $function instanceof MethodReflection
            && self::CONSTRUCTOR === \strtolower($function->getName())
            && $function->getDeclaringClass()->getName() === $className
            && !$write->getScope()->isInAnonymousFunction()
            && $fetch instanceof PropertyFetch && $this->isThis($fetch);
    }

    /**
     * Assigned with = on $this in one statement of the constructor that runs once: not inside a loop nor a function declared in it.
     */
    private function isAssignedOnceInConstructor(ClassMethod $constructor, string $name): bool
    {
        $assigns = $this->nodeFinder->find(
            $constructor->stmts ?? [],
            fn (Node $node): bool => $node instanceof Assign && $node->var instanceof PropertyFetch && $this->isThis($node->var)
                && $node->var->name instanceof Identifier && $node->var->name->toString() === $name,
        );
        if (1 !== \count($assigns)) {
            return false;
        }

        return !$this->isInLoopOrClosure($constructor->stmts ?? [], $assigns[0]);
    }

    /**
     * @param array<Node> $statements
     */
    private function isInLoopOrClosure(array $statements, Node $assign): bool
    {
        $enclosing = $this->nodeFinder->find(
            $statements,
            static fn (Node $node): bool => $node instanceof Stmt\For_ || $node instanceof Stmt\Foreach_ || $node instanceof Stmt\While_
                || $node instanceof Stmt\Do_ || $node instanceof FunctionLike,
        );

        foreach ($enclosing as $node) {
            if (null !== $this->nodeFinder->findFirst([$node], static fn (Node $inner): bool => $inner === $assign)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The statements of the traits it uses, and of theirs.
     *
     * @return array<Stmt>
     */
    private function traitStatements(ClassReflection $class): array
    {
        $statements = [];
        foreach ($class->getTraits(true) as $trait) {
            $file        = $trait->getFileName();
            $declaration = null === $file ? null : $this->classLikeParser->declaration($file, $trait->getName());
            if (null !== $declaration) {
                $statements = [...$statements, ...$declaration->stmts];
            }
        }

        return $statements;
    }

    /**
     * The properties unset() anywhere in the class or its traits, which PHPStan does not count as writes.
     *
     * @param array<Stmt> $statements
     *
     * @return list<string>
     */
    private function unsetProperties(array $statements): array
    {
        $names = [];
        foreach ($this->nodeFinder->findInstanceOf($statements, Stmt\Unset_::class) as $unset) {
            foreach ($unset->vars as $var) {
                if ($var instanceof PropertyFetch && $var->name instanceof Identifier) {
                    $names[] = $var->name->toString();
                }
            }
        }

        return $names;
    }

    /**
     * A write on $this or on another object of this class, not on an object of another class that has a property of
     * the same name.
     */
    private function isOnThisClass(PropertyWrite $write, string $className): bool
    {
        $fetch = $write->getFetch();
        if (!$fetch instanceof PropertyFetch || $this->isThis($fetch)) {
            return true;
        }

        return \in_array($className, $write->getScope()->getType($fetch->var)->getObjectClassNames(), true);
    }

    /**
     * The properties of $this taken by reference, which a readonly property does not allow: iterated by reference, the
     * right side of =&, destructured by reference, or returned by a function that returns by reference.
     *
     * @param array<Stmt> $statements
     *
     * @return list<string>
     */
    private function referencedProperties(array $statements): array
    {
        $names = [];
        foreach ($this->nodeFinder->find($statements, static fn (Node $node): bool => true) as $node) {
            $referenced = match (true) {
                $node instanceof Stmt\Foreach_ && $node->byRef                                                                                         => [$node->expr],
                $node instanceof AssignRef                                                                                                             => [$node->expr, $node->var],
                $node instanceof Assign && ($node->var instanceof List_ || $node->var instanceof Expr\Array_) && $this->hasByReferenceItem($node->var) => [$node->expr],
                $node instanceof FunctionLike && $node->returnsByRef()                                                                                 => $this->returnedExpressions($node),
                default                                                                                                                                => [],
            };

            foreach ($referenced as $expression) {
                $name = $this->baseProperty($expression);
                if (null !== $name) {
                    $names[] = $name;
                }
            }
        }

        return $names;
    }

    private function hasByReferenceItem(List_|Expr\Array_ $list): bool
    {
        return \array_any($list->items, static fn (?ArrayItem $item): bool => null !== $item && $item->byRef);
    }

    /**
     * @return list<Expr>
     */
    private function returnedExpressions(FunctionLike $function): array
    {
        if ($function instanceof ArrowFunction) {
            return [$function->expr];
        }

        $returns = $this->nodeFinder->findInstanceOf($function->getStmts() ?? [], Stmt\Return_::class);

        return \array_values(\array_filter(\array_map(static fn (Stmt\Return_ $return): ?Expr => $return->expr, $returns)));
    }

    /**
     * The property of $this an expression is or is an offset of: $this->items, $this->items['key'].
     */
    private function baseProperty(Expr $expression): ?string
    {
        while ($expression instanceof ArrayDimFetch) {
            $expression = $expression->var;
        }

        return $expression instanceof PropertyFetch && $this->isThis($expression) && $expression->name instanceof Identifier
            ? $expression->name->toString()
            : null;
    }

    /**
     * The promoted parameters taken by reference (private array &$items), which a readonly property cannot be.
     *
     * @return list<string>
     */
    private function byReferenceParameters(Class_ $class): array
    {
        $names = [];
        foreach ($class->getMethod(self::CONSTRUCTOR)->params ?? [] as $parameter) {
            if ($parameter->byRef && $parameter->var instanceof Variable && \is_string($parameter->var->name)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * @param array<Stmt> $statements
     */
    private function callsItsConstructorAgain(array $statements): bool
    {
        return null !== $this->nodeFinder->findFirst(
            $statements,
            static fn (Node $node): bool => $node instanceof MethodCall && $node->var instanceof Variable && self::THIS === $node->var->name
                && $node->name instanceof Identifier && self::CONSTRUCTOR === \strtolower($node->name->toString()),
        );
    }

    private function isThis(PropertyFetch $fetch): bool
    {
        return $fetch->var instanceof Variable && self::THIS === $fetch->var->name;
    }
}
