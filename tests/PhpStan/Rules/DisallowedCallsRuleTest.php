<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan\Rules;

use Kibanly\CodingStandard\PhpStan\Rules\DisallowedCallsChecker;
use Kibanly\CodingStandard\PhpStan\Rules\DisallowedCallsRule;
use Kibanly\CodingStandard\Tests\PhpStan\ErrorIdentifiers;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * @extends RuleTestCase<DisallowedCallsRule>
 */
final class DisallowedCallsRuleTest extends RuleTestCase
{
    use ErrorIdentifiers;

    private const string DATA = __DIR__ . '/../../Fixtures/phpstan/Rules';

    private ?DisallowedCallsChecker $checker = null;

    #[\Override]
    protected function getRule(): Rule
    {
        return new DisallowedCallsRule($this->checker ?? self::disallowedCalls($this), $this->createReflectionProvider());
    }

    #[Test]
    public function it_reports_the_calls_no_entry_allows(): void
    {
        $this->analyse([self::DATA . '/calls.php', self::DATA . '/allowed/legacy.php', self::DATA . '/allowed/reporting.php'], [
            ['Calling var_dump() is forbidden, debugging left behind.', 12],
            ['Calling app\util\legacyhelper() is forbidden, use the new helper.', 13],
            ['Calling print_r() is forbidden, debugging left behind.', 15],
            ['Calling unserialize() is forbidden, pass allowed_classes.', 18],
            ['Calling unserialize() is forbidden, pass allowed_classes.', 19],
            ['Calling unserialize() is forbidden, pass allowed_classes.', 20],
            ['Calling phpinfo() is forbidden, reveals the environment.', 21],
            ['Calling eval() is forbidden, runs strings as code.', 22],
            ['Calling exit() is forbidden, ends the process.', 27],
            ['Calling die() is forbidden, ends the process.', 32],
            ['Calling shell_exec() is forbidden, runs a shell command.', 41],
            ['Calling var_dump() is forbidden, debugging left behind.', 42],
            ['Calling shell_exec() is forbidden, runs a shell command.', 43],
            ['Calling shell_exec() is forbidden, runs a shell command.', 44],
            ['Calling var_dump() is forbidden, debugging left behind.', 81],
            ['Calling shell_exec() is forbidden, runs a shell command.', 82],
            ['Calling shell_exec() is forbidden, runs a shell command.', 83],
            ['Calling var_dump() is forbidden, debugging left behind.', 84],
            ['Calling shell_exec() is forbidden, runs a shell command.', 85],
            ['Calling var_dump() is forbidden, debugging left behind.', 89],
        ]);
    }

    /**
     * Another entry for date_create() that applies elsewhere (Legacy/) does not allow it where this one applies; the
     * classes of the entry are DisallowedClassesExtension's (StandardRulesTest).
     */
    #[Test]
    public function a_function_of_disallow_in_is_reported_only_in_its_paths_at_any_depth(): void
    {
        $this->analyse([self::DATA . '/domain-dates/Orders/Domain/Model/Order.php', self::DATA . '/domain-dates/Domain/Orders/VO/Period.php', self::DATA . '/domain-dates/Orders/Infrastructure/OrderMapper.php'], [
            ['Calling date_create() is forbidden, use a date value object.', 17],
            ['Calling date_create_immutable_from_format() is forbidden, use a date value object.', 18],
        ]);
    }

    #[Test]
    public function an_unknown_usage_of_a_class_is_told_when_phpstan_starts(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The entry disallowed.dateTime of extra.disallowedCalls has the usage properties, which is not one of PHPStan\'s ClassNameUsageLocation');

        new DisallowedCallsChecker($this->createReflectionProvider(), [['classes' => ['DateTime'], 'message' => 'use a date value object', 'identifier' => 'disallowed.dateTime', 'usages' => ['properties']]], __DIR__);
    }

    #[Test]
    public function a_glob_of_allow_in_through_a_symlink_matches_the_real_file(): void
    {
        $link = \sys_get_temp_dir() . '/allowed-' . \bin2hex(\random_bytes(4));
        \symlink((string) \realpath(self::DATA . '/allowed'), $link);
        $this->checker = new DisallowedCallsChecker($this->createReflectionProvider(), [
            ['functions' => ['phpinfo'], 'message' => 'reveals the environment', 'identifier' => 'disallowed.unsafe', 'allowIn' => [$link . '/*.php']],
        ], (string) \realpath(__DIR__ . '/../../..'));

        try {
            $this->analyse([self::DATA . '/allowed/legacy.php'], []);
        } finally {
            \unlink($link);
        }
    }

    #[Test]
    public function an_entry_without_functions_nor_classes_is_told_when_phpstan_starts(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The entry disallowed.typo of extra.disallowedCalls names no functions nor classes');

        new DisallowedCallsChecker($this->createReflectionProvider(), [['message' => 'typo', 'identifier' => 'disallowed.typo']], __DIR__);
    }

    /**
     * The configuration of the tests, as a project writes it: names in any case, with or without a leading \, and a
     * folder of allowIn without a glob and with ../.
     */
    public static function disallowedCalls(RuleTestCase $test): DisallowedCallsChecker
    {
        return new DisallowedCallsChecker($test->createReflectionProvider(), [
            ['functions' => ['Var_Dump', '\print_r'], 'message' => 'debugging left behind', 'identifier' => 'disallowed.debug', 'allowWithArgument' => ['position' => 2, 'name' => 'return', 'value' => true]],
            ['functions' => ['App\Util\legacyHelper'], 'message' => 'use the new helper', 'identifier' => 'disallowed.legacy'],
            ['functions' => ['unserialize'], 'message' => 'pass allowed_classes', 'identifier' => 'disallowed.unserialize', 'allowWithArgument' => ['position' => 2, 'name' => 'options', 'key' => 'allowed_classes', 'notValue' => true]],
            ['functions' => ['phpinfo'], 'message' => 'reveals the environment', 'identifier' => 'disallowed.unsafe', 'allowIn' => ['tests/Fixtures/../Fixtures/phpstan/Rules/allowed']],
            ['functions' => ['eval'], 'message' => 'runs strings as code', 'identifier' => 'disallowed.unsafe'],
            ['functions' => ['exit', 'die'], 'message' => 'ends the process', 'identifier' => 'disallowed.exit'],
            ['functions' => ['shell_exec'], 'message' => 'runs a shell command', 'identifier' => 'disallowed.execution'],
            ['classes' => ['\DateTime', 'datetimeimmutable'], 'functions' => ['date_create', 'date_create_immutable_from_format'], 'message' => 'use a date value object', 'identifier' => 'disallowed.dateTime', 'disallowIn' => ['*/Domain/*Model/*', '*/Domain/*VO/*'], 'usages' => ['new', 'property']],
            ['functions' => ['date_create'], 'classes' => ['DateTime'], 'message' => 'not in legacy', 'identifier' => 'disallowed.legacyDate', 'disallowIn' => ['*/Legacy/*']],
            ['classes' => ['SplObjectStorage'], 'message' => 'use a collection', 'identifier' => 'disallowed.storage'],
        ], (string) \realpath(__DIR__ . '/../../..'));
    }

    #[Test]
    public function its_errors_have_their_identifiers(): void
    {
        $this->assertIdentifiers([self::DATA . '/calls.php', self::DATA . '/domain-dates/Orders/Domain/Model/Order.php'], ['disallowed.dateTime', 'disallowed.debug', 'disallowed.execution', 'disallowed.exit', 'disallowed.legacy', 'disallowed.unsafe', 'disallowed.unserialize']);
    }
}
