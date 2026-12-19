<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan;

use PhpParser\Error;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser;
use PhpParser\ParserFactory;

/**
 * The whole declaration of a class or a trait, with the bodies of its methods, read from its file once per process.
 * PHPStan's own parser (@defaultAnalysisParser) leaves out the bodies of the files it does not analyse (a trait of
 * vendor/ or of an excluded folder), where an unset() or an assignment must be seen too.
 */
final class ClassLikeParser
{
    private readonly Parser $parser;
    private readonly NodeFinder $nodeFinder;

    /** @var array<string, array<string, ClassLike>> the named class-likes of each file, by lower-case name */
    private array $files = [];

    public function __construct()
    {
        $this->parser     = new ParserFactory()->createForHostVersion();
        $this->nodeFinder = new NodeFinder();
    }

    public function declaration(string $file, string $name): ?ClassLike
    {
        $this->files[$file] ??= $this->classLikes($file);

        return $this->files[$file][\strtolower($name)] ?? null;
    }

    /**
     * @return array<string, ClassLike>
     */
    private function classLikes(string $file): array
    {
        try {
            $statements = $this->parser->parse((string) \file_get_contents($file)) ?? [];
        } catch (Error) {
            return [];
        }

        $classLikes = [];
        foreach ($this->nodeFinder->findInstanceOf(new NodeTraverser(new NameResolver())->traverse($statements), ClassLike::class) as $classLike) {
            if (null !== $classLike->namespacedName) {
                $classLikes[$classLike->namespacedName->toLowerString()] = $classLike;
            }
        }

        return $classLikes;
    }
}
