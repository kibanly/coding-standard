<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\Rules\NamingRule;
use Kibanly\CodingStandard\Tests\PhpStan\ErrorIdentifiers;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<NamingRule>
 */
final class NamingRuleTest extends RuleTestCase
{
    use ErrorIdentifiers;

    private const string DATA = __DIR__ . '/../../Fixtures/phpstan/Rules/naming.php';

    private ?string $interfaceSuffix = 'Interface';
    private ?string $traitSuffix     = 'Trait';
    private bool $uppercaseConstants = true;

    /** @var array<string, string> */
    private array $suffixes = ['\\Throwable' => 'Exception'];

    #[\Override]
    protected function getRule(): Rule
    {
        return new NamingRule($this->createReflectionProvider(), $this->suffixes, $this->interfaceSuffix, $this->traitSuffix, $this->uppercaseConstants);
    }

    #[Test]
    public function it_reports_the_names_the_team_does_not_follow(): void
    {
        $this->analyse([self::DATA], [
            ['App\Naming\OrderRepository should end with Interface.', 7],
            ['App\Naming\OrderFailure should end with ExceptionInterface.', 9],
            ['App\Naming\OrderMissing should end with Exception.', 13],
            ['App\Naming\OrderLogging should end with Trait.', 17],
            ['Constant maxGifts should be in UPPER_CASE.', 22],
            ['Constant defaultName should be in UPPER_CASE.', 27],
            ['App\Naming\PaymentRefused should end with Exception.', 43],
            ['App\Naming\OrderSerializable should end with Exception.', 51],
            ['Constant pageSize should be in UPPER_CASE.', 61],
        ]);
    }

    #[Test]
    public function a_null_suffix_and_uppercase_constants_off_are_not_checked_and_an_exception_interface_ends_in_exception(): void
    {
        $this->interfaceSuffix    = null;
        $this->traitSuffix        = null;
        $this->uppercaseConstants = false;

        $this->analyse([self::DATA], [
            ['App\Naming\OrderFailure should end with Exception.', 9],
            ['App\Naming\OrderExceptionInterface should end with Exception.', 11],
            ['App\Naming\OrderMissing should end with Exception.', 13],
            ['App\Naming\PaymentRefused should end with Exception.', 43],
            ['App\Naming\OrderSerializable should end with Exception.', 51],
        ]);
    }

    #[Test]
    public function a_class_of_two_unrelated_classes_of_the_suffixes_may_end_with_either(): void
    {
        $this->suffixes           = ['\\JsonSerializable' => 'Serializable', '\\Throwable' => 'Exception'];
        $this->interfaceSuffix    = null;
        $this->traitSuffix        = null;
        $this->uppercaseConstants = false;

        $this->analyse([self::DATA], [
            ['App\Naming\OrderFailure should end with Exception.', 9],
            ['App\Naming\OrderExceptionInterface should end with Exception.', 11],
            ['App\Naming\OrderMissing should end with Exception.', 13],
            ['App\Naming\PaymentRefused should end with Serializable or Exception.', 43],
        ]);
    }

    #[Test]
    public function the_closest_class_of_the_suffixes_wins_whatever_their_order(): void
    {
        $this->suffixes           = ['App\Naming\BaseController' => 'Controller', 'App\Naming\ActionController' => 'Action'];
        $this->interfaceSuffix    = null;
        $this->traitSuffix        = null;
        $this->uppercaseConstants = false;

        $this->analyse([self::DATA], [
            ['App\Naming\CancelOrder should end with Action.', 41],
        ]);
    }

    #[Test]
    public function a_class_of_the_suffixes_that_does_not_exist_is_an_error_once(): void
    {
        $this->suffixes           = ['App\Naming\OrderRepositry' => 'Repository'];
        $this->interfaceSuffix    = null;
        $this->traitSuffix        = null;
        $this->uppercaseConstants = false;

        $this->analyse([self::DATA], [
            ['extra.naming.suffixes names App\Naming\OrderRepositry, which does not exist: correct it in the PHPStan configuration.', 7],
        ]);
    }

    #[Test]
    public function its_errors_have_their_identifiers(): void
    {
        $this->assertIdentifiers([self::DATA], ['extra.classSuffix', 'extra.constantCase']);
    }
}
