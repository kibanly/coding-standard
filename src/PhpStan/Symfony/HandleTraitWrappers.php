<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Symfony;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\TraitUseAdaptation\Alias;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;

/**
 * The methods of the project's src/ that return what a Messenger handler returns, for phpstan-symfony's
 * messenger.handleTraitWrappers, so each call returns the handler's type instead of mixed: the public methods that call
 * HandleTrait's $this->handle() (the trait used by the class or by a parent of src/, also renamed with an alias), or
 * that read the result of the HandledStamp (a BaseController's queryHandler() and commandHandler()). phpstan-symfony
 * only matches the class the method is called on and its interfaces, not its parents, so each one is listed for its
 * class, every class of src/ that extends it (the controllers that call $this->queryHandler()) and the interfaces of
 * those classes that declare it.
 */
final class HandleTraitWrappers
{
    private const string HANDLE_TRAIT  = 'Symfony\Component\Messenger\HandleTrait';
    private const string HANDLED_STAMP = 'Symfony\Component\Messenger\Stamp\HandledStamp';
    private const string HANDLE        = 'handle';
    private const string GET_RESULT    = 'getresult';
    private const string THIS          = 'this';
    private const string PHP_FILES     = '/\.php$/';
    private const string CLASS_KEYWORD = 'class';
    private const string HASH          = 'xxh128';

    /** @var array<string, list<string>> the wrappers, by the paths, times and sizes of the directory's files */
    private static array $found = [];

    /**
     * Once per state of the directory: PHPStan loads its configuration, and so extensions.php, several times a run.
     *
     * @return list<string> Class::method
     */
    public static function in(string $directory): array
    {
        if (!\is_dir($directory)) {
            return [];
        }

        $files = self::files($directory);
        $state = \hash(self::HASH, \serialize(\array_map(static fn (\SplFileInfo $file): array => [$file->getPathname(), $file->getMTime(), $file->getSize()], $files)));

        return self::$found[$state] ??= self::wrappers($files);
    }

    /**
     * @param list<\SplFileInfo> $files
     *
     * @return list<string>
     */
    private static function wrappers(array $files): array
    {
        $classes  = self::classes($files);
        $wrappers = [];
        foreach ($classes as $class) {
            $names = self::wrapperMethods($class, self::handleMethods($classes, $class));
            foreach ([$class, ...self::subclasses($classes, $class)] as $owner) {
                foreach ($names as $name) {
                    $wrappers[] = $owner->namespacedName . '::' . $name;
                    foreach ($owner->implements as $interface) {
                        if (\interface_exists($interface->toString()) && \method_exists($interface->toString(), $name)) {
                            $wrappers[] = $interface->toString() . '::' . $name;
                        }
                    }
                }
            }
        }

        // In order, so the configuration and the result cache do not change with the order the filesystem lists them
        $wrappers = \array_values(\array_unique($wrappers));
        \sort($wrappers);

        return $wrappers;
    }

    /**
     * @return list<\SplFileInfo> its PHP files
     */
    private static function files(string $directory): array
    {
        $files = [];
        foreach (new \RegexIterator(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)), self::PHP_FILES) as $file) {
            if ($file instanceof \SplFileInfo) {
                $files[] = $file;
            }
        }

        return $files;
    }

    /**
     * @param list<\SplFileInfo> $files
     *
     * @return array<string, Class_> the named classes of the files, with their names resolved, by lowercase name
     */
    private static function classes(array $files): array
    {
        $parser  = new ParserFactory()->createForHostVersion();
        $finder  = new NodeFinder();
        $classes = [];
        foreach ($files as $file) {
            $code = (string) \file_get_contents($file->getPathname());
            if (!\str_contains($code, self::CLASS_KEYWORD)) {
                continue;
            }

            try {
                $statements = $parser->parse($code) ?? [];
            } catch (Error) {
                continue;
            }

            foreach ($finder->findInstanceOf(new NodeTraverser(new NameResolver())->traverse($statements), Class_::class) as $class) {
                if (null !== $class->namespacedName) {
                    $classes[$class->namespacedName->toLowerString()] ??= $class;
                }
            }
        }

        return $classes;
    }

    /**
     * The names HandleTrait's handle() has in the class, in lower case, when it or a parent of src/ uses the trait:
     * handle, and its aliases (use HandleTrait { handle as handleQuery; }, to expose a public handle() of its own).
     *
     * @param array<string, Class_> $classes
     *
     * @return list<string>
     */
    private static function handleMethods(array $classes, Class_ $class): array
    {
        $names   = [];
        $visited = [];
        for ($current = $class; null !== $current && !isset($visited[\spl_object_id($current)]); $current = $classes[$current->extends?->toLowerString() ?? ''] ?? null) {
            $visited[\spl_object_id($current)] = true;
            foreach ($current->getTraitUses() as $traitUse) {
                if (\array_any($traitUse->traits, static fn (Node\Name $trait): bool => self::HANDLE_TRAIT === $trait->toString())) {
                    $names = [...$names, self::HANDLE, ...self::aliases($traitUse)];
                }
            }
        }

        return $names;
    }

    /**
     * @return list<string> the new names of handle(), in lower case
     */
    private static function aliases(TraitUse $traitUse): array
    {
        $aliases = [];
        foreach ($traitUse->adaptations as $adaptation) {
            $fromHandleTrait = null === $adaptation->trait || self::HANDLE_TRAIT === $adaptation->trait->toString();
            if ($adaptation instanceof Alias && null !== $adaptation->newName && $fromHandleTrait && self::HANDLE === $adaptation->method->toLowerString()) {
                $aliases[] = $adaptation->newName->toLowerString();
            }
        }

        return $aliases;
    }

    /**
     * @param list<string> $handleMethods
     *
     * @return list<string>
     */
    private static function wrapperMethods(Class_ $class, array $handleMethods): array
    {
        $names = [];
        foreach ($class->getMethods() as $method) {
            if ($method->isPublic() && !$method->isStatic() && (self::callsHandle($method, $handleMethods) || self::readsHandledStamp($method))) {
                $names[] = $method->name->toString();
            }
        }

        return $names;
    }

    /**
     * @param list<string> $handleMethods
     */
    private static function callsHandle(ClassMethod $method, array $handleMethods): bool
    {
        return [] !== $handleMethods && null !== new NodeFinder()->findFirst(
            $method->stmts ?? [],
            static fn (Node $node): bool => $node instanceof MethodCall && $node->var instanceof Variable && self::THIS === $node->var->name
                && $node->name instanceof Identifier && \in_array($node->name->toLowerString(), $handleMethods, true),
        );
    }

    /**
     * It reads HandledStamp::getResult(): $envelope->last(HandledStamp::class)?->getResult().
     */
    private static function readsHandledStamp(ClassMethod $method): bool
    {
        $finder = new NodeFinder();

        return null !== $finder->findFirst(
            $method->stmts ?? [],
            static fn (Node $node): bool => ($node instanceof MethodCall || $node instanceof NullsafeMethodCall)
                && $node->name instanceof Identifier && self::GET_RESULT === $node->name->toLowerString(),
        ) && null !== $finder->findFirst(
            $method->stmts ?? [],
            static fn (Node $node): bool => $node instanceof Node\Name && self::HANDLED_STAMP === $node->toString(),
        );
    }

    /**
     * The classes of src/ that extend it, directly or through others.
     *
     * @param array<string, Class_> $classes
     *
     * @return list<Class_>
     */
    private static function subclasses(array $classes, Class_ $class): array
    {
        $parents    = [(string) $class->namespacedName?->toLowerString() => true];
        $subclasses = [];
        do {
            $found = false;
            foreach ($classes as $name => $candidate) {
                if (null !== $candidate->extends && isset($parents[$candidate->extends->toLowerString()]) && !isset($parents[$name])) {
                    $parents[$name] = true;
                    $subclasses[]   = $candidate;
                    $found          = true;
                }
            }
        } while ($found);

        return $subclasses;
    }
}
