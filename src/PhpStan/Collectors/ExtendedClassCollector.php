<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Collectors;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Collectors\Collector;
use PHPStan\Node\InClassNode;

/**
 * The class each analysed class extends, an anonymous one too: a class that one of them extends cannot be final.
 *
 * @implements Collector<InClassNode, string>
 */
final readonly class ExtendedClassCollector implements Collector
{
    public function __construct(private bool $enabled) {}

    #[\Override]
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): ?string
    {
        if (!$this->enabled) {
            return null;
        }

        return $node->getClassReflection()->getParentClass()?->getName();
    }
}
