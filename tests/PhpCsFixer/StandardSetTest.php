<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpCsFixer;

use Kibanly\CodingStandard\PhpCsFixer\StandardSet;
use Kibanly\CodingStandard\Tests\TemporaryProject;
use PhpCsFixer\FixerFactory;
use PhpCsFixer\RuleSet\RuleSet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The whole standard on files of a project, with a project's .php-cs-fixer.dist.php (Fixtures/php-cs-fixer), as `make cs-fix` leaves them.
 * Between them, the fixtures show what every rule the team changes or adds to the sets does.
 */
final class StandardSetTest extends TestCase
{
    private const string PROJECT_DIR     = __DIR__ . '/../Fixtures/php-cs-fixer/Project';
    private const string CONFIG          = __DIR__ . '/../Fixtures/php-cs-fixer/.php-cs-fixer.dist.php';
    private const string UPDATE_FIXTURES = 'UPDATE_FIXTURES';

    // They change what the code does: == and the $strict of in_array() are left as written (no tool asks for them), and
    // final is the stricter analysis' (FinalClassRule)
    private const array LEFT_OUT = ['strict_comparison', 'strict_param', 'final_internal_class'];

    // Its data providers are named after the test in a first run and renamed in a second one (README, Adopting it).
    private const string TWO_RUNS_FIXTURE = 'OrderTest';

    private ?TemporaryProject $project = null;

    #[\Override]
    protected function tearDown(): void
    {
        $this->project?->remove();
    }

    #[Test]
    #[DataProvider('provide_it_applies_the_standard_cases')]
    public function it_applies_the_standard(string $fixture, string $path): void
    {
        $this->project = new TemporaryProject();
        $file          = $this->project->addFile($path, self::PROJECT_DIR . '/' . $fixture . '/input.php');
        $this->project->addPhpConfig(self::CONFIG);

        // Future mode turns every deprecation (a rule renamed or removed...) into an error.
        [$exitCode, $output] = $this->project->run('php-cs-fixer', ['fix', '--no-interaction', '--using-cache=no'], ['PHP_CS_FIXER_FUTURE_MODE' => '1']);

        self::assertSame(0, $exitCode, $output);
        if ('1' === \getenv(self::UPDATE_FIXTURES)) {
            \copy($file, self::PROJECT_DIR . '/' . $fixture . '/expected.php');
        }

        self::assertFileEquals(self::PROJECT_DIR . '/' . $fixture . '/expected.php', $file);
    }

    /**
     * Project/<fixture>/input.php, fixed as the project's file of that path, gives its expected.php.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function provide_it_applies_the_standard_cases(): iterable
    {
        yield 'an entity' => ['Order', 'src/Domain/Order.php'];
        yield 'a use case' => ['PlaceOrder', 'src/Application/PlaceOrder.php'];
        yield 'a test' => ['OrderTest', 'tests/Domain/OrderTest.php'];
        yield 'a value object' => ['Money', 'src/Domain/Money.php'];
        yield 'an enum' => ['OrderStatus', 'src/Domain/OrderStatus.php'];
        yield 'the migrations to PHP 8.5' => ['Token', 'src/Domain/Token.php'];
        yield 'the migrations of older code' => ['Notice', 'src/Domain/Notice.php'];
        yield 'the rules of the team' => ['Report', 'src/Infrastructure/Report.php'];
        yield 'the blank lines between members' => ['Members', 'src/Domain/Members.php'];
    }

    #[Test]
    #[DataProvider('provide_a_second_run_changes_nothing_cases')]
    public function a_second_run_changes_nothing(string $fixture, string $path): void
    {
        $this->project = new TemporaryProject();
        $file          = $this->project->addFile($path, self::PROJECT_DIR . '/' . $fixture . '/expected.php');
        $this->project->addPhpConfig(self::CONFIG);

        [$exitCode, $output] = $this->project->run('php-cs-fixer', ['fix', '--no-interaction', '--using-cache=no']);

        self::assertSame(0, $exitCode, $output);
        self::assertFileEquals(self::PROJECT_DIR . '/' . $fixture . '/expected.php', $file, '`make cs` would fail right after `make cs-fix`');
    }

    /**
     * The expected.php of every fixture but the one that needs two runs, fixed again.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function provide_a_second_run_changes_nothing_cases(): iterable
    {
        foreach (self::provide_it_applies_the_standard_cases() as $name => $case) {
            if (self::TWO_RUNS_FIXTURE !== $case[0]) {
                yield $name => $case;
            }
        }
    }

    #[Test]
    public function every_rule_exists_and_its_configuration_is_valid(): void
    {
        $rules = $this->resolvedRules(new StandardSet());

        $fixers = new FixerFactory()
            ->registerBuiltInFixers()
            ->useRuleSet(new RuleSet($rules))
            ->getFixers();

        self::assertCount(\count($rules), $fixers);
    }

    #[Test]
    public function it_leaves_the_strict_comparisons_and_final_out(): void
    {
        $rules = $this->resolvedRules(new StandardSet());

        foreach (self::LEFT_OUT as $rule) {
            self::assertArrayNotHasKey($rule, $rules);
        }
        self::assertSame(['assertions' => ['assertSame', 'assertNotSame']], $rules['php_unit_construct'] ?? null);
    }

    /**
     * The rules the standard turns on, with the sets resolved as PHP-CS-Fixer resolves them in the library.
     *
     * @return array<string, array<string, mixed>|true>
     */
    private function resolvedRules(StandardSet $set): array
    {
        return new RuleSet($set->getRules())->getRules();
    }
}
