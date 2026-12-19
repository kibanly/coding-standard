<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\Collectors\ExtendedClassCollector;
use Kibanly\CodingStandard\PhpStan\Collectors\NonFinalClassCollector;
use Kibanly\CodingStandard\PhpStan\Doctrine\ProxiedEntities;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\CollectedDataNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A class that no analysed class extends is final (extra.finalClass), when the project's classes are all analysed: not on
 * a few files, where the class that extends it may be in another. PHPStan only tells when files alone are passed, so
 * analysing a folder (phpstan analyse src/Domain) reports a class extended in another one: run it on the whole paths. A
 * class extended only in tests/, in excludePaths, or mocked in a test, which are not analysed, is reported too: final
 * breaks it, so it is marked @final or @api, or gets an ignore with its reason. After a change to the Doctrine mapping or
 * to native lazy objects, clear the result cache (phpstan clear-result-cache), which does not track them.
 *
 * @implements Rule<CollectedDataNode>
 */
final readonly class FinalClassRule implements Rule
{
    private const string IDENTIFIER = 'extra.finalClass';
    private const string TIP        = 'If it is a Doctrine entity mapped in XML, set doctrine.objectManagerLoader so PHPStan reads its mapping.';

    public function __construct(private ProxiedEntities $proxiedEntities) {}

    #[\Override]
    public function getNodeType(): string
    {
        return CollectedDataNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->isOnlyFilesAnalysis()) {
            return [];
        }

        $extended = [];
        foreach ($node->get(ExtendedClassCollector::class) as $parents) {
            foreach ($parents as $parent) {
                $extended[\strtolower($parent)] = true;
            }
        }

        $errors = [];
        foreach ($node->get(NonFinalClassCollector::class) as $file => $classes) {
            foreach ($classes as [$class, $line]) {
                if (isset($extended[\strtolower($class)])) {
                    continue;
                }

                $error = RuleErrorBuilder::message(\sprintf('Class %s is not extended: make it final.', $class))
                    ->identifier(self::IDENTIFIER)
                    ->file($file)
                    ->line($line);
                if ($this->proxiedEntities->isMappingPartial()) {
                    $error->tip(self::TIP);
                }

                $errors[] = $error->build();
            }
        }

        return $errors;
    }
}
