<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan;

use Kibanly\CodingStandard\PhpStan\SymfonyProject;
use Kibanly\CodingStandard\Tests\Fixtures\Symfony\BuildDirKernel;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PhpStanConfigTest extends TestCase
{
    private const string CONFIG_DIR = __DIR__ . '/../../src/PhpStan/config';

    private string $projectDir;

    #[\Override]
    protected function setUp(): void
    {
        $this->projectDir = \sys_get_temp_dir() . '/coding-standard-phpstan-' . \bin2hex(\random_bytes(6));
        \mkdir($this->projectDir . '/vendor/composer', recursive: true);
        $this->projectDir = (string) \realpath($this->projectDir);
        \chdir($this->projectDir);
    }

    #[\Override]
    protected function tearDown(): void
    {
        \exec('rm -rf ' . \escapeshellarg($this->projectDir));
    }

    #[Test]
    #[RunInSeparateProcess]
    public function without_a_symfony_application_it_includes_no_config_of_symfony_nor_doctrine(): void
    {
        $this->install(['phpstan/phpstan-doctrine']);

        self::assertSame(['includes' => [], 'parameters' => [], 'services' => []], $this->extensionsConfig());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function a_symfony_project_gets_its_console_its_container_and_a_descriptor_per_custom_doctrine_type(): void
    {
        $this->install(['symfony/framework-bundle', 'phpstan/phpstan-symfony', 'phpstan/phpstan-doctrine', 'doctrine/doctrine-bundle'], '2.0.28.0');
        \mkdir($this->projectDir . '/bin');
        \file_put_contents($this->projectDir . '/bin/console', "<?php\n\nuse App\\Infrastructure\\Symfony\\Kernel;\nuse Symfony\\Bundle\\FrameworkBundle\\Console\\Application;\n");
        \file_put_contents($this->projectDir . '/.env', "APP_ENV=local\nAPP_DEBUG=1\n");

        $containerXml = $this->projectDir . '/var/cache/dev/App_Infrastructure_Symfony_KernelDevDebugContainer.xml';
        \mkdir(\dirname($containerXml), recursive: true);
        \file_put_contents($containerXml, <<<'XML'
            <?xml version="1.0" encoding="utf-8"?>
            <container xmlns="http://symfony.com/schema/dic/services">
              <parameters>
                <parameter key="doctrine.dbal.connection_factory.types" type="collection">
                  <parameter key="id" type="collection">
                    <parameter key="class">Kibanly\Id\Doctrine\Type\IdType</parameter>
                  </parameter>
                  <parameter key="json" type="collection">
                    <parameter key="class">Doctrine\DBAL\Types\JsonType</parameter>
                  </parameter>
                </parameter>
              </parameters>
            </container>
            XML);

        self::assertSame([
            'includes'   => [$this->configFile('rules/symfony.neon'), $this->configFile('rules/doctrine.neon')],
            'parameters' => [
                'symfony' => ['containerXmlPath' => $containerXml],
                'extra'   => ['naming' => ['suffixes' => ['Symfony\Bundle\FrameworkBundle\Controller\AbstractController' => 'Controller']]],
            ],
            'services' => [[
                'factory'   => 'PHPStan\Type\Doctrine\Descriptors\ReflectionDescriptor',
                'arguments' => ['Kibanly\Id\Doctrine\Type\IdType'],
                'tags'      => ['phpstan.doctrine.typeDescriptor'],
            ]],
        ], $this->extensionsConfig());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function the_methods_that_wrap_messengers_handle_trait_are_its_wrappers(): void
    {
        $this->install(['symfony/framework-bundle', 'phpstan/phpstan-symfony']);
        \mkdir($this->projectDir . '/bin');
        \file_put_contents($this->projectDir . '/bin/console', "<?php\n");
        \mkdir($this->projectDir . '/src/Bus', recursive: true);
        \file_put_contents($this->projectDir . '/src/Bus/DispatcherInterface.php', <<<'PHP'
            <?php

            namespace App\Bus;

            interface DispatcherInterface
            {
                public function query(object $query): mixed;
            }
            PHP);
        \file_put_contents($this->projectDir . '/src/Bus/Dispatcher.php', <<<'PHP'
            <?php

            namespace App\Bus;

            use Symfony\Component\Messenger\HandleTrait;

            final class Dispatcher implements DispatcherInterface
            {
                use HandleTrait;

                public function query(object $query): mixed
                {
                    return $this->handle($query);
                }

                public function command(object $command): mixed
                {
                    return $this->handle($command);
                }

                public function name(): string
                {
                    return 'bus';
                }

                private function quietly(object $message): mixed
                {
                    return $this->handle($message);
                }
            }
            PHP);
        \mkdir($this->projectDir . '/src/Controller');
        \file_put_contents($this->projectDir . '/src/Controller/BaseController.php', <<<'PHP'
            <?php

            namespace App\Controller;

            use Symfony\Component\Messenger\MessageBusInterface;
            use Symfony\Component\Messenger\Stamp\HandledStamp;

            class BaseController
            {
                public function __construct(private MessageBusInterface $queryBus) {}

                public function queryHandler(object $query): mixed
                {
                    return $this->queryBus->dispatch($query)->last(HandledStamp::class)?->getResult();
                }
            }
            PHP);
        \file_put_contents($this->projectDir . '/src/Controller/QueryHandlerInterface.php', <<<'PHP'
            <?php

            namespace App\Controller;

            interface QueryHandlerInterface
            {
                public function queryHandler(object $query): mixed;
            }
            PHP);
        \file_put_contents($this->projectDir . '/src/Controller/ListOrdersController.php', <<<'PHP'
            <?php

            namespace App\Controller;

            final class ListOrdersController extends BaseController implements QueryHandlerInterface
            {
            }
            PHP);
        \file_put_contents($this->projectDir . '/src/Bus/AbstractBus.php', <<<'PHP'
            <?php

            namespace App\Bus;

            use Symfony\Component\Messenger\HandleTrait;

            abstract class AbstractBus
            {
                use HandleTrait;
            }
            PHP);
        \file_put_contents($this->projectDir . '/src/Bus/OrderBus.php', <<<'PHP'
            <?php

            namespace App\Bus;

            final class OrderBus extends AbstractBus
            {
                public function order(object $query): mixed
                {
                    return $this->handle($query);
                }
            }
            PHP);
        \file_put_contents($this->projectDir . '/src/Bus/QueryBus.php', <<<'PHP'
            <?php

            namespace App\Bus;

            use Symfony\Component\Messenger\HandleTrait;

            final class QueryBus
            {
                use HandleTrait {
                    handle as handleQuery;
                }

                public function handle(object $query): mixed
                {
                    return $this->handleQuery($query);
                }
            }
            PHP);
        require_once $this->projectDir . '/src/Bus/DispatcherInterface.php';
        require_once $this->projectDir . '/src/Controller/QueryHandlerInterface.php';

        $config = $this->extensionsConfig();

        self::assertIsArray($config);
        self::assertSame(
            [
                'App\Bus\Dispatcher::command',
                'App\Bus\Dispatcher::query',
                'App\Bus\DispatcherInterface::query',
                'App\Bus\OrderBus::order',
                'App\Bus\QueryBus::handle',
                'App\Controller\BaseController::queryHandler',
                'App\Controller\ListOrdersController::queryHandler',
                'App\Controller\QueryHandlerInterface::queryHandler',
            ],
            $config['parameters']['symfony']['messenger']['handleTraitWrappers'] ?? null,
        );
    }

    #[Test]
    #[RunInSeparateProcess]
    public function a_phpstan_doctrine_older_than_2_0_28_gets_no_doctrine_config(): void
    {
        $this->install(['symfony/framework-bundle', 'phpstan/phpstan-symfony', 'phpstan/phpstan-doctrine', 'doctrine/doctrine-bundle'], '2.0.27.0');
        \mkdir($this->projectDir . '/bin');
        \file_put_contents($this->projectDir . '/bin/console', "<?php\n");

        $config = $this->extensionsConfig();

        self::assertIsArray($config);
        self::assertSame([$this->configFile('rules/symfony.neon')], $config['includes']);
    }

    #[Test]
    #[RunInSeparateProcess]
    public function a_laravel_project_with_larastan_gets_its_config(): void
    {
        $this->install(['laravel/framework', 'larastan/larastan'], '3.16.0.0');

        self::assertSame([
            'includes'   => [$this->configFile('rules/laravel.neon')],
            'parameters' => ['extra' => ['naming' => ['suffixes' => ['Illuminate\Routing\Controller' => 'Controller']]]],
            'services'   => [],
        ], $this->extensionsConfig());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function larastan_outside_a_laravel_project_gets_no_config(): void
    {
        $this->install(['larastan/larastan'], '3.16.0.0');

        self::assertSame(['includes' => [], 'parameters' => [], 'services' => []], $this->extensionsConfig());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function what_it_computes_from_the_project_is_in_a_file_that_changes_with_it_so_phpstan_rebuilds_its_container(): void
    {
        $this->install(['symfony/framework-bundle', 'phpstan/phpstan-symfony']);
        \mkdir($this->projectDir . '/bin');
        \file_put_contents($this->projectDir . '/bin/console', "<?php\n");
        \mkdir($this->projectDir . '/src');
        $bus = $this->projectDir . '/src/Bus.php';
        \file_put_contents($bus, <<<'PHP'
            <?php

            use Symfony\Component\Messenger\HandleTrait;

            final class Bus
            {
                use HandleTrait;

                public function query(object $query): mixed
                {
                    return $this->handle($query);
                }
            }
            PHP);

        $before = $this->computedFile();
        self::assertSame($before, $this->computedFile());

        \file_put_contents($bus, \str_replace('function query', 'function command', (string) \file_get_contents($bus)));

        self::assertNotSame($before, $this->computedFile());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function a_computed_file_left_empty_by_a_full_disk_is_written_again(): void
    {
        $this->install(['laravel/framework']);
        $file = $this->computedFile();
        \file_put_contents($file, '');

        self::assertSame($file, $this->computedFile());
        self::assertSame(['Illuminate\Routing\Controller' => 'Controller'], $this->extensionsConfig()['parameters']['extra']['naming']['suffixes'] ?? null);
    }

    #[Test]
    #[RunInSeparateProcess]
    public function a_temporary_folder_others_can_write_in_is_not_used(): void
    {
        $this->install(['laravel/framework']);
        $folder = \dirname($this->computedFile());
        \chmod($folder, 0o777);

        try {
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessage($folder . ' is not the current user\'s');

            $this->computedFile();
        } finally {
            \chmod($folder, 0o700);
        }
    }

    #[Test]
    #[RunInSeparateProcess]
    public function a_laravel_11_project_also_names_its_own_base_controller(): void
    {
        $this->install(['laravel/framework']);
        \mkdir($this->projectDir . '/app/Http/Controllers', recursive: true);
        \file_put_contents($this->projectDir . '/app/Http/Controllers/Controller.php', "<?php\n\nnamespace App\\Http\\Controllers;\n\nabstract class Controller {}\n");

        self::assertSame(
            ['Illuminate\Routing\Controller' => 'Controller', 'App\Http\Controllers\Controller' => 'Controller'],
            $this->extensionsConfig()['parameters']['extra']['naming']['suffixes'] ?? null,
        );
    }

    #[Test]
    #[RunInSeparateProcess]
    public function without_kernel_class_nor_console_the_kernel_is_symfonys_default_in_dev(): void
    {
        self::assertSame($this->projectDir . '/var/cache/dev/App_KernelDevDebugContainer.xml', SymfonyProject::containerXmlPath());
        self::assertFalse(SymfonyProject::isInstalled('phpstan/phpstan-symfony'));
    }

    #[Test]
    #[RunInSeparateProcess]
    public function the_container_is_where_the_kernel_builds_it(): void
    {
        $_SERVER['KERNEL_CLASS'] = BuildDirKernel::class;

        self::assertSame(
            \sys_get_temp_dir() . '/coding-standard-build/dev/Kibanly_CodingStandard_Tests_Fixtures_Symfony_BuildDirKernelDevDebugContainer.xml',
            SymfonyProject::containerXmlPath(),
        );
    }

    /**
     * extensions.php, with what it computes read back from its file (ComputedConfig).
     *
     * @return array{includes: list<string>, parameters: array<mixed>, services: array<mixed>}
     */
    private function extensionsConfig(): array
    {
        $includes = (require self::CONFIG_DIR . '/extensions.php')['includes'];
        $computed = [];
        if (\str_contains((string) \end($includes), \sys_get_temp_dir())) {
            $computed = require \array_pop($includes);
        }

        return ['includes' => $includes, 'parameters' => $computed['parameters'] ?? [], 'services' => $computed['services'] ?? []];
    }

    private function computedFile(): string
    {
        $includes = (require self::CONFIG_DIR . '/extensions.php')['includes'];

        return (string) \end($includes);
    }

    private function configFile(string $name): string
    {
        return (string) \realpath(self::CONFIG_DIR . '/' . $name);
    }

    /**
     * @param list<string> $packages
     */
    private function install(array $packages, string $version = '1.0.0'): void
    {
        $versions = \array_fill_keys($packages, ['version' => $version]);
        \file_put_contents($this->projectDir . '/vendor/composer/installed.php', '<?php return ' . \var_export(['versions' => $versions], return: true) . ';');
    }
}
