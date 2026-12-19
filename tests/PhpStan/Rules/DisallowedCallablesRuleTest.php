<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\Rules\DisallowedCallablesRule;
use Kibanly\CodingStandard\Tests\PhpStan\ErrorIdentifiers;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<DisallowedCallablesRule>
 */
final class DisallowedCallablesRuleTest extends RuleTestCase
{
    use ErrorIdentifiers;

    #[\Override]
    protected function getRule(): Rule
    {
        return new DisallowedCallablesRule(DisallowedCallsRuleTest::disallowedCalls($this));
    }

    #[Test]
    public function a_forbidden_function_taken_as_a_callable_is_reported(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/phpstan/Rules/callables.php'], [
            ['Calling shell_exec() is forbidden, runs a shell command.', 9],
            ['Calling var_dump() is forbidden, debugging left behind.', 11],
            ['Calling var_dump() is forbidden, debugging left behind.', 14],
        ]);
    }

    #[Test]
    public function its_errors_have_their_identifiers(): void
    {
        $this->assertIdentifiers([__DIR__ . '/../../Fixtures/phpstan/Rules/callables.php'], ['disallowed.debug', 'disallowed.execution']);
    }
}
