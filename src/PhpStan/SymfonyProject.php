<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan;

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The project's Symfony application as PHPStan sees it: its kernel, in the dev environment, and what its
 * compiled container says.
 */
final class SymfonyProject
{
    private const string ENVIRONMENT            = 'dev';
    private const string DEFAULT_KERNEL_CLASS   = 'App\Kernel';
    private const string CONTAINER_CLASS_METHOD = 'getContainerClass';
    private const string CONSOLE                = '/bin/console';
    private const string KERNEL_IMPORT          = '/^use\s+([\w\\\]+Kernel);/m';
    private const string FRAMEWORK_BUNDLE       = 'symfony/framework-bundle';
    private const string INSTALLED_PACKAGES     = '/vendor/composer/installed.php';
    private const string SERVICES_NAMESPACE     = 'http://symfony.com/schema/dic/services';
    private const string DOCTRINE_TYPES         = "//c:parameter[@key='doctrine.dbal.connection_factory.types']/c:parameter/c:parameter[@key='class']";
    private const string DBAL_TYPES_NAMESPACE   = 'Doctrine\DBAL\Types\\';

    /** The types phpstan-doctrine describes with a descriptor of its own, better than a ReflectionDescriptor. */
    private const array DESCRIBED_TYPES = [
        'Ramsey\Uuid\Doctrine\UuidType',
        'Ramsey\Uuid\Doctrine\UuidBinaryType',
        'Ramsey\Uuid\Doctrine\UuidBinaryOrderedTimeType',
        'Symfony\Bridge\Doctrine\Types\UuidType',
        'Symfony\Bridge\Doctrine\Types\UlidType',
    ];

    private static ?KernelInterface $kernel = null;

    /** @var array<string, string> the container XML's path, by project */
    private static array $containerXmlPaths = [];

    /** @var array<string, true> the projects whose .env is loaded */
    private static array $loadedEnvironments = [];

    /** @var array<string, array<string, mixed>> the project's installed packages, by installed.php */
    private static array $installed = [];

    /**
     * Whether the project has the package, at $minimumVersion or later when given.
     */
    public static function isInstalled(string $package, ?string $minimumVersion = null): bool
    {
        $installed = self::installedPackages()[$package] ?? null;
        if (!\is_array($installed)) {
            return false;
        }

        $version = $installed['version'] ?? null;

        return null === $minimumVersion || (\is_string($version) && \version_compare($version, $minimumVersion, '>='));
    }

    /**
     * A Symfony application: FrameworkBundle and a console (a library that only develops with FrameworkBundle has none).
     */
    public static function isApplication(): bool
    {
        return self::isInstalled(self::FRAMEWORK_BUNDLE) && \is_file(self::projectDir() . self::CONSOLE);
    }

    /**
     * Where FrameworkBundle dumps the debug container (%kernel.build_dir%/%kernel.container_class%.xml), asked to the
     * kernel itself, not booted: it knows APP_BUILD_DIR, APP_CACHE_DIR or a getBuildDir() of its own. Without the kernel
     * class, Symfony's default.
     */
    public static function containerXmlPath(): string
    {
        return self::$containerXmlPaths[self::projectDir()] ??= self::findContainerXmlPath();
    }

    /**
     * The DBAL types the project registers (DoctrineBundle's doctrine.dbal.types, in its dev container) that
     * phpstan-doctrine does not know yet: neither Doctrine's own nor those it has a descriptor for.
     *
     * @return list<string>
     */
    public static function customDoctrineTypes(): array
    {
        $containerXml = self::containerXmlPath();
        $container    = \is_file($containerXml) ? \simplexml_load_file($containerXml) : false;
        if (false === $container) {
            return [];
        }

        $container->registerXPathNamespace('c', self::SERVICES_NAMESPACE);
        $types   = [];
        $classes = $container->xpath(self::DOCTRINE_TYPES);
        foreach (\is_array($classes) ? $classes : [] as $class) {
            $type = (string) $class;
            if (!\str_starts_with($type, self::DBAL_TYPES_NAMESPACE) && !\in_array($type, self::DESCRIBED_TYPES, strict: true)) {
                $types[] = $type;
            }
        }

        return $types;
    }

    public static function kernel(): KernelInterface
    {
        if (self::$kernel instanceof KernelInterface) {
            return self::$kernel;
        }

        $kernel = self::newKernel() ?? throw new \LogicException(\sprintf('The kernel class "%s" does not exist or is not a Symfony kernel.', self::kernelClass()));
        $kernel->boot();

        return self::$kernel = $kernel;
    }

    /**
     * Doctrine's registry, with every EntityManager of the project: phpstan-doctrine (2.0.28 or later) takes the one of
     * each entity.
     */
    public static function managerRegistry(): ManagerRegistry
    {
        $registry = self::kernel()->getContainer()->get('doctrine');
        if (!$registry instanceof ManagerRegistry) {
            throw new \LogicException('The service "doctrine" is not a Doctrine registry: is DoctrineBundle enabled?');
        }

        return $registry;
    }

    private static function findContainerXmlPath(): string
    {
        $kernel = self::newKernel();
        if (null !== $kernel) {
            $containerClass = new \ReflectionMethod($kernel, self::CONTAINER_CLASS_METHOD)->invoke($kernel);
            if (\is_string($containerClass)) {
                return $kernel->getBuildDir() . '/' . $containerClass . '.xml';
            }
        }

        return \sprintf('%s/var/cache/%s/%s%sDebugContainer.xml', self::projectDir(), self::ENVIRONMENT, \str_replace('\\', '_', self::kernelClass()), \ucfirst(self::ENVIRONMENT));
    }

    /**
     * The project's kernel in the dev environment with debug, not booted: null when its class does not exist or is not a
     * kernel.
     */
    private static function newKernel(): ?KernelInterface
    {
        self::loadEnvironment();
        $kernelClass = self::kernelClass();
        if (!\class_exists($kernelClass) || !\is_subclass_of($kernelClass, KernelInterface::class)) {
            return null;
        }

        return new $kernelClass(self::ENVIRONMENT, true);
    }

    /**
     * vendor/composer/installed.php, read once per project.
     *
     * @return array<mixed>
     */
    private static function installedPackages(): array
    {
        $installedFile = self::projectDir() . self::INSTALLED_PACKAGES;
        if (!isset(self::$installed[$installedFile])) {
            $installed                       = \is_file($installedFile) ? require $installedFile : [];
            self::$installed[$installedFile] = \is_array($installed) && \is_array($installed['versions'] ?? null) ? $installed['versions'] : [];
        }

        return self::$installed[$installedFile];
    }

    /**
     * The dev environment with debug, whatever APP_ENV and APP_DEBUG the shell or the container set: only a debug
     * container is dumped as XML, and make phpstan warms it up. Once per project.
     */
    private static function loadEnvironment(): void
    {
        if (isset(self::$loadedEnvironments[self::projectDir()])) {
            return;
        }

        $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = self::ENVIRONMENT;

        $envFile = self::projectDir() . '/.env';
        if (\class_exists(Dotenv::class) && \is_file($envFile)) {
            new Dotenv()->bootEnv($envFile);
        }

        self::$loadedEnvironments[self::projectDir()] = true;
    }

    /**
     * KERNEL_CLASS if the project sets it, or else the kernel its bin/console imports, or else Symfony's App\Kernel.
     */
    private static function kernelClass(): string
    {
        $kernelClass = $_SERVER['KERNEL_CLASS'] ?? null;
        if (\is_string($kernelClass) && '' !== $kernelClass) {
            return $kernelClass;
        }

        $console = self::projectDir() . self::CONSOLE;
        if (\is_file($console) && 1 === \preg_match(self::KERNEL_IMPORT, (string) \file_get_contents($console), $import)) {
            return $import[1];
        }

        return self::DEFAULT_KERNEL_CLASS;
    }

    private static function projectDir(): string
    {
        return (string) \getcwd();
    }
}
