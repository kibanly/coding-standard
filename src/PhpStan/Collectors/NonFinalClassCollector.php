<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Collectors;

use Kibanly\CodingStandard\PhpStan\Doctrine\ProxiedEntities;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;

/**
 * The classes that could be final: not abstract, not anonymous, not an extension point with the api tag, not one with
 * the final tag (Symfony's way to say final while tests still mock it), and not a Doctrine entity the ORM extends with a
 * proxy (ProxiedEntities).
 *
 * @implements Collector<InClassNode, array{string, int}>
 */
final readonly class NonFinalClassCollector implements Collector
{
    /** The api or final tag as a whole, not apiVersion: an extension point, or Symfony's final that tests can still mock */
    private const string NOT_FINAL_TAGS = '/@(?:api|final)(?![\w-])/';

    public function __construct(
        private bool $enabled,
        private ProxiedEntities $proxiedEntities,
    ) {}

    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /**
     * @return array{string, int}|null the class and its line
     */
    #[\Override]
    public function processNode(Node $node, Scope $scope): ?array
    {
        $class = $node->getOriginalNode();
        if (!$this->enabled || !$class instanceof Class_ || $class->isFinal() || $class->isAbstract() || $class->isAnonymous()) {
            return null;
        }

        if (1 === \preg_match(self::NOT_FINAL_TAGS, $class->getDocComment()?->getText() ?? '')) {
            return null;
        }

        $reflection = $node->getClassReflection();
        if ($this->proxiedEntities->isProxied($reflection)) {
            return null;
        }

        return [$reflection->getName(), $class->name?->getStartLine() ?? $class->getStartLine()];
    }
}
