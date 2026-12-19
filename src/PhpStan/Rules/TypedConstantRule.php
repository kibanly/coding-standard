<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A class constant declares its type (const int MAX = 10), as a property does.
 *
 * @implements Rule<ClassLike>
 */
final readonly class TypedConstantRule implements Rule
{
    private const string IDENTIFIER = 'extra.constantType';

    public function __construct(private bool $enabled) {}

    #[\Override]
    public function getNodeType(): string
    {
        return ClassLike::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$this->enabled) {
            return [];
        }

        // The class-like itself, not each class that uses a trait: a trait's constant is reported once, used or not
        $errors = [];
        foreach ($node->getConstants() as $classConst) {
            if (null !== $classConst->type) {
                continue;
            }

            foreach ($classConst->consts as $const) {
                $errors[] = RuleErrorBuilder::message(\sprintf('Constant %s should declare its type.', $const->name->toString()))
                    ->identifier(self::IDENTIFIER)
                    ->line($const->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }
}
