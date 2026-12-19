<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Node\FunctionCallableNode;
use PHPStan\Rules\Rule;

/**
 * A function extra.disallowedCalls forbids, taken as a callable (shell_exec(...), array_map(var_dump(...), ...), $name(...)):
 * called later, it runs the same (DisallowedCallsChecker).
 *
 * @implements Rule<FunctionCallableNode>
 */
final readonly class DisallowedCallablesRule implements Rule
{
    public function __construct(private DisallowedCallsChecker $disallowedCalls) {}

    #[\Override]
    public function getNodeType(): string
    {
        return FunctionCallableNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $name = $node->getName();
        if (!$name instanceof Name) {
            return $this->disallowedCalls->namedBy($name, null, $scope);
        }

        return $this->disallowedCalls->errors($this->disallowedCalls->functionName($name, $scope), null, $scope);
    }
}
