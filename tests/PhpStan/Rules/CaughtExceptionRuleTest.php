<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\Rules\CaughtExceptionRule;
use Kibanly\CodingStandard\Tests\PhpStan\ErrorIdentifiers;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * An empty catch without a comment with text, and a new exception thrown from a catch (with new or a static factory, with
 * or without a variable) without the caught one as its previous when it takes it, are reported; a comment, rethrowing,
 * passing it (by position, by name or inside a wrapping call), a factory or a constructor that cannot take it (mixed
 * does not count), the throw of a nested catch and the throw of a closure are not.
 *
 * @extends RuleTestCase<CaughtExceptionRule>
 */
final class CaughtExceptionRuleTest extends RuleTestCase
{
    use ErrorIdentifiers;

    private const string DATA = __DIR__ . '/../../Fixtures/phpstan/Rules/exceptions.php';

    private bool $emptyCatch        = true;
    private bool $previousException = true;

    #[\Override]
    protected function getRule(): Rule
    {
        return new CaughtExceptionRule($this->createReflectionProvider(), $this->emptyCatch, $this->previousException);
    }

    #[Test]
    public function it_reports_the_swallowed_exceptions_and_the_lost_previous_ones(): void
    {
        $this->analyse([self::DATA], [
            ['The catch of RuntimeException swallows the exception: rethrow it, handle it, or say in a comment why it is ignored.', 45],
            ['The catch of LogicException|RuntimeException swallows the exception: rethrow it, handle it, or say in a comment why it is ignored.', 50],
            ['The catch of RuntimeException swallows the exception: rethrow it, handle it, or say in a comment why it is ignored.', 55],
            ['Pass the caught RuntimeException to App\Exceptions\PaymentFailedException as its previous exception.', 68],
            ['Catch the RuntimeException in a variable and pass it to App\Exceptions\PaymentFailedException as its previous exception.', 74],
            ['Pass the caught RuntimeException to App\Exceptions\PaymentFailedException as its previous exception.', 80],
            ['Pass the caught RuntimeException to App\Exceptions\PaymentFailedException as its previous exception.', 165],
            ['Pass the caught RuntimeException to App\Exceptions\PaymentFailedException as its previous exception.', 171],
            ['The catch of RuntimeException swallows the exception: rethrow it, handle it, or say in a comment why it is ignored.', 182],
        ]);
    }

    #[Test]
    public function each_check_can_be_turned_off(): void
    {
        $this->emptyCatch        = false;
        $this->previousException = false;

        $this->analyse([self::DATA], []);
    }

    #[Test]
    public function its_errors_have_their_identifiers(): void
    {
        $this->assertIdentifiers([self::DATA], ['extra.emptyCatch', 'extra.previousException']);
    }
}
