<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\Rules\TypedConstantRule;
use Kibanly\CodingStandard\Tests\PhpStan\ErrorIdentifiers;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<TypedConstantRule>
 */
final class TypedConstantRuleTest extends RuleTestCase
{
    use ErrorIdentifiers;

    #[\Override]
    protected function getRule(): Rule
    {
        return new TypedConstantRule(enabled: true);
    }

    #[Test]
    public function a_constant_without_its_type_is_reported_once_also_in_a_trait(): void
    {
        $this->analyse([__DIR__ . '/../../Fixtures/phpstan/Rules/constants.php'], [
            ['Constant MAX_LINES should declare its type.', 9],
            ['Constant MAX_DISCOUNTS should declare its type.', 17],
            ['Constant WEB should declare its type.', 27],
        ]);
    }

    #[Test]
    public function its_errors_have_their_identifiers(): void
    {
        $this->assertIdentifiers([__DIR__ . '/../../Fixtures/phpstan/Rules/constants.php'], ['extra.constantType']);
    }
}
