<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan;

use Kibanly\CodingStandard\Tests\TemporaryProject;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * A project's phpstan.dist.neon (Fixtures/phpstan) on its files (Fixtures/phpstan/Project): it analyses src/, not tests/, which has
 * the same error, at level 5 (OrderNotes passes a nullable string, which only the stricter analysis reports), with the disallowed calls: var_dump(); var_export()
 * returning and json_decode() pass. OrderLegacy has one call of each other group (debugging, a shell command, phpinfo() and
 * highlight_file(), unserialize() without options, mt_rand(), error_log()), each with its identifier; unserialize() with its options, new \DateTime()
 * outside the domain model (reported in Domain/Model, OrderPlacement: new, the types of a property, a parameter and a
 * return, and new of a child, PlacedAt; not instanceof), each declaration once though its PHPDoc repeats it or it is a
 * promoted property, and an anonymous child by no name of its own (OrderWindow); the same declaration in two classes
 * of a file, two anonymous classes, and a child's parameter named as its parent's promoted property, each apart (OrderSlots), global and a superglobal pass; OrderShutdown, eval() and exit
 * (language constructs, which disallowed-calls checks with rules of their own). And the names (the standard's NamingRule): an
 * exception without the Exception suffix, an interface without the Interface one, a trait without the Trait one, and a
 * constant not in UPPER_CASE or without its type (OrderLimits); an abstract class needs no Abstract prefix (OrderEvent). An interface that extends \Throwable is named FooExceptionInterface, like Symfony's
 * (OrderExceptionInterface passes); with another name (OrderFailure) it is reported. A controller of the
 * framework the project has ends in Controller (OrderListing extends Symfony's AbstractController). A property its named
 * constructor assigns on new self() is initialized (OrderNumber). phpstan-strict-rules' array_filter() without a
 * callback is reported (OrderLines). A final class with only readonly properties is reported by the stricter
 * analysis alone (OrderSummary).
 */
final class StandardRulesTest extends TestCase
{
    private const string PROJECT_DIR = __DIR__ . '/../Fixtures/phpstan/Project';
    private const string CONFIG      = __DIR__ . '/../Fixtures/phpstan/phpstan.dist.neon';
    private const string LIBRARY_DIR = __DIR__ . '/../..';

    private TemporaryProject $project;

    #[\Override]
    protected function setUp(): void
    {
        $this->project = new TemporaryProject();
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->project->remove();
    }

    #[Test]
    public function it_analyses_src_only(): void
    {
        foreach ($this->projectFiles() as $file) {
            $this->project->addFile($file, self::PROJECT_DIR . '/' . $file);
        }

        $config = (string) \file_get_contents(self::CONFIG);
        $config = \str_replace('vendor/kibanly/coding-standard', (string) \realpath(self::LIBRARY_DIR), $config);
        \file_put_contents($this->project->dir . '/phpstan.dist.neon', $config);
        // A project with FrameworkBundle installed, so its controllers end in Controller.
        \mkdir($this->project->dir . '/vendor/composer', recursive: true);
        \file_put_contents($this->project->dir . '/vendor/composer/installed.php', "<?php return ['versions' => ['symfony/framework-bundle' => ['version' => '7.4.0']]];");

        [, $output] = $this->project->run('phpstan', ['analyse', '--no-progress', '--error-format=json', '--memory-limit=1G']);

        self::assertSame([
            'src/Orders/Domain/Model/OrderPlacement.php:11 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:15 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:18 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:23 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:30 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderSlots.php:19 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderSlots.php:29 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderSlots.php:34 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderSlots.php:46 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderSlots.php:49 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderSlots.php:9 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderWindow.php:10 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderWindow.php:12 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderWindow.php:20 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderWindow.php:27 disallowed.dateTime',
            'src/Orders/OrderBackup.php:11 backtick.deprecated',
            'src/Orders/OrderCoupon.php:13 nullCoalesce.variable',
            'src/Orders/OrderFailure.php:7 extra.classSuffix',
            'src/Orders/OrderIds.php:11 return.type',
            'src/Orders/OrderLegacy.php:15 disallowed.debug',
            'src/Orders/OrderLegacy.php:16 disallowed.execution',
            'src/Orders/OrderLegacy.php:17 disallowed.unsafe',
            'src/Orders/OrderLegacy.php:18 disallowed.unsafe',
            'src/Orders/OrderLegacy.php:19 disallowed.unserialize',
            'src/Orders/OrderLegacy.php:22 disallowed.random',
            'src/Orders/OrderLegacy.php:23 disallowed.debug',
            'src/Orders/OrderLimits.php:10 extra.constantCase',
            'src/Orders/OrderLimits.php:11 extra.constantType',
            'src/Orders/OrderLines.php:16 arrayFilter.strict',
            'src/Orders/OrderListing.php:9 extra.classSuffix',
            'src/Orders/OrderLogging.php:7 extra.classSuffix',
            'src/Orders/OrderLogging.php:7 trait.unused',
            'src/Orders/OrderNotFound.php:7 extra.classSuffix',
            'src/Orders/OrderPayload.php:15 disallowed.debug',
            'src/Orders/OrderRepository.php:7 extra.classSuffix',
            'src/Orders/OrderShutdown.php:11 disallowed.unsafe',
            'src/Orders/OrderShutdown.php:12 disallowed.exit',
            'src/Orders/OrderTotals.php:15 varTag.type',
        ], $this->errors($output), $output);
    }

    #[Test]
    public function a_project_without_src_replaces_the_paths(): void
    {
        $this->project->addFile('app/Orders/OrderCoupon.php', self::PROJECT_DIR . '/src/Orders/OrderCoupon.php');
        $this->project->addFile('app/Orders/OrderIds.php', self::PROJECT_DIR . '/src/Orders/OrderIds.php');
        $this->project->addFile('app/Orders/OrderPayload.php', self::PROJECT_DIR . '/src/Orders/OrderPayload.php');
        $this->project->addFile('app/Orders/OrderTotals.php', self::PROJECT_DIR . '/src/Orders/OrderTotals.php');
        $config = "includes:\n    - " . \realpath(self::LIBRARY_DIR) . "/src/PhpStan/config/rules.neon\n\nparameters:\n    paths!:\n        - app/\n";
        \file_put_contents($this->project->dir . '/phpstan.dist.neon', $config);

        [, $output] = $this->project->run('phpstan', ['analyse', '--no-progress', '--error-format=json', '--memory-limit=1G']);

        self::assertSame([
            'app/Orders/OrderCoupon.php:13 nullCoalesce.variable',
            'app/Orders/OrderIds.php:11 return.type',
            'app/Orders/OrderPayload.php:15 disallowed.debug',
            'app/Orders/OrderTotals.php:15 varTag.type',
        ], $this->errors($output), $output);
    }

    #[Test]
    public function the_stricter_analysis_is_level_8_without_the_types_of_arrays_and_generics(): void
    {
        $this->project->addFile('src/Orders/OrderNotes.php', self::PROJECT_DIR . '/src/Orders/OrderNotes.php');
        $this->project->addFile('src/Orders/OrderTotals.php', self::PROJECT_DIR . '/src/Orders/OrderTotals.php');
        $this->project->addFile('src/Orders/OrderSummary.php', self::PROJECT_DIR . '/src/Orders/OrderSummary.php');
        $config = "includes:\n    - " . \realpath(self::LIBRARY_DIR) . "/src/PhpStan/config/rules-strict.neon\n";
        \file_put_contents($this->project->dir . '/phpstan.dist.neon', $config);

        [, $output] = $this->project->run('phpstan', ['analyse', '--no-progress', '--error-format=json', '--memory-limit=1G']);

        self::assertSame([
            'src/Orders/OrderNotes.php:11 argument.type',
            'src/Orders/OrderSummary.php:7 extra.readonlyClass',
            'src/Orders/OrderTotals.php:15 varTag.type',
        ], $this->errors($output), $output);
    }

    #[Test]
    public function a_project_configures_the_extra_rules(): void
    {
        $this->project->addFile('src/Orders/OrderLimits.php', self::PROJECT_DIR . '/src/Orders/OrderLimits.php');
        $this->project->addFile('src/Orders/OrderRepository.php', self::PROJECT_DIR . '/src/Orders/OrderRepository.php');
        $this->project->addFile('src/Orders/OrderLegacy.php', self::PROJECT_DIR . '/src/Orders/OrderLegacy.php');
        $this->project->addFile('src/Orders/OrderCoupon.php', self::PROJECT_DIR . '/src/Orders/OrderCoupon.php');
        $this->project->addFile('src/Orders/Domain/Model/OrderPlacement.php', self::PROJECT_DIR . '/src/Orders/Domain/Model/OrderPlacement.php');
        $this->project->addFile('src/Orders/Infrastructure/PlacedAt.php', self::PROJECT_DIR . '/src/Orders/Infrastructure/PlacedAt.php');
        \mkdir($this->project->dir . '/src/Legacy/Domain/Model', recursive: true);
        \file_put_contents($this->project->dir . '/src/Legacy/Domain/Model/LegacyPlacement.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App\Legacy\Domain\Model;

            final class LegacyPlacement
            {
                public function __construct(private \DateTimeImmutable $placedAt = new \DateTimeImmutable()) {}

                public function placedAt(): \DateTimeImmutable
                {
                    return $this->placedAt;
                }
            }
            PHP);
        \file_put_contents($this->project->dir . '/src/Orders/OrderQueue.php', <<<'PHP'
            <?php

            declare(strict_types=1);

            namespace App\Orders;

            final class OrderQueue
            {
                public function __construct(public \SplObjectStorage $pending, \SplObjectStorage $done)
                {
                    $pending->addAll($done);
                }
            }
            PHP);
        $config = "includes:\n    - " . \realpath(self::LIBRARY_DIR) . "/src/PhpStan/config/rules.neon\n\nparameters:\n    extra:\n        naming:\n            interfaceSuffix: null\n            uppercaseConstants: false\n        typedConstants: false\n        disallowedCalls:\n"
            . "            -\n                functions: [strtoupper]\n                message: 'use mb_strtoupper()'\n                identifier: disallowed.multibyte\n"
            . "            -\n                functions: [phpinfo]\n                message: 'the PHP page reads it'\n                identifier: disallowed.unsafe\n                allowIn: [src/Orders/OrderLegacy.php]\n"
            . "            -\n                classes: [DateTime, DateTimeImmutable]\n                message: 'the legacy domain keeps them'\n                identifier: disallowed.dateTime\n                allowIn: [src/Legacy/Domain/Model]\n"
            . "            -\n                classes: [SplObjectStorage]\n                message: 'use a collection'\n                identifier: disallowed.storage\n                usages: [parameter]\n";
        \file_put_contents($this->project->dir . '/phpstan.dist.neon', $config);

        [, $output] = $this->project->run('phpstan', ['analyse', '--no-progress', '--error-format=json', '--memory-limit=1G']);

        // Allowing the dates in src/Legacy/Domain/Model allows them there (LegacyPlacement), and keeps them forbidden in
        // the rest of the domain model and allowed outside it (OrderLegacy)
        self::assertSame([
            'src/Orders/Domain/Model/OrderPlacement.php:11 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:15 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:18 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:23 disallowed.dateTime',
            'src/Orders/Domain/Model/OrderPlacement.php:30 disallowed.dateTime',
            'src/Orders/OrderCoupon.php:11 disallowed.multibyte',
            'src/Orders/OrderCoupon.php:13 nullCoalesce.variable',
            'src/Orders/OrderLegacy.php:15 disallowed.debug',
            'src/Orders/OrderLegacy.php:16 disallowed.execution',
            'src/Orders/OrderLegacy.php:18 disallowed.unsafe',
            'src/Orders/OrderLegacy.php:19 disallowed.unserialize',
            'src/Orders/OrderLegacy.php:22 disallowed.random',
            'src/Orders/OrderLegacy.php:23 disallowed.debug',
            // An entry with parameter but not property still reports a promoted one, as a parameter
            'src/Orders/OrderQueue.php:9 disallowed.storage',
            'src/Orders/OrderQueue.php:9 disallowed.storage',
        ], $this->errors($output), $output);
    }

    /**
     * The errors, as "path:line identifier", sorted.
     *
     * @return list<string>
     */
    private function errors(string $output): array
    {
        $report = \json_decode(\mb_substr($output, (int) \mb_strpos($output, '{')), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($report);
        self::assertIsArray($report['files'] ?? null, $output);
        self::assertSame([], $report['errors'] ?? null, $output);

        $errors = [];
        foreach ($report['files'] as $file => $result) {
            self::assertIsString($file);
            self::assertIsArray($result);
            self::assertIsArray($result['messages'] ?? null);
            foreach ($result['messages'] as $message) {
                self::assertIsArray($message);
                self::assertIsString($message['identifier'] ?? null);
                self::assertIsInt($message['line']);
                $errors[] = \sprintf('%s:%d %s', \mb_substr($file, \mb_strlen((string) \realpath($this->project->dir)) + 1), $message['line'], $message['identifier']);
            }
        }

        \sort($errors);

        return $errors;
    }

    /**
     * @return list<string> the project's files, relative to its root
     */
    private function projectFiles(): array
    {
        $files    = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::PROJECT_DIR, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            self::assertInstanceOf(\SplFileInfo::class, $file);
            $files[] = \mb_substr($file->getPathname(), \mb_strlen(self::PROJECT_DIR) + 1);
        }

        return $files;
    }
}
