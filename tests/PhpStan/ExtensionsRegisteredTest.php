<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan;

use PHPStan\Collectors\Collector;
use PHPStan\ExtensionInstaller\GeneratedConfig;
use PHPStan\Rules\Properties\ReadWritePropertiesExtension;
use PHPStan\Rules\RestrictedUsage\RestrictedClassNameUsageExtension;
use PHPStan\Rules\Rule;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Every rule, collector and extension of src/ is a service of the configuration, with the tag PHPStan runs it by: one
 * left out of rules/extra.neon, or without its tag, would never run, and its own test would still pass.
 */
final class ExtensionsRegisteredTest extends PHPStanTestCase
{
    private const string SOURCES   = __DIR__ . '/../../src/PhpStan';
    private const string NAMESPACE = 'Kibanly\CodingStandard\PhpStan\\';
    private const string PHP_FILE  = '.php';

    /** The tag of the services of each kind */
    private const array TAGS = [
        Rule::class                              => 'phpstan.rules.rule',
        Collector::class                         => 'phpstan.collector',
        ReadWritePropertiesExtension::class      => 'phpstan.properties.readWriteExtension',
        RestrictedClassNameUsageExtension::class => 'phpstan.restrictedClassNameUsageExtension',
    ];

    /**
     * The standard's configuration with the extensions phpstan/extension-installer loads, as PHPStan does.
     */
    #[\Override]
    public static function getAdditionalConfigFiles(): array
    {
        $files = [];
        foreach (GeneratedConfig::EXTENSIONS as $extension) {
            foreach ($extension['extra']['includes'] ?? [] as $include) {
                $files[] = $extension['install_path'] . '/' . $include;
            }
        }

        return [...$files, self::SOURCES . '/config/rules.neon'];
    }

    #[Test]
    public function every_rule_collector_and_extension_of_src_is_registered_with_its_tag(): void
    {
        $checked = 0;
        foreach (self::classes() as $class) {
            foreach (self::TAGS as $interface => $tag) {
                if (!\is_subclass_of($class, $interface)) {
                    continue;
                }

                $registered = \array_map(static fn (object $service): string => $service::class, self::getContainer()->getServicesByTag($tag));
                self::assertContains($class, $registered, \sprintf('%s is not a service tagged %s in rules/extra.neon.', $class, $tag));
                ++$checked;
            }
        }

        self::assertGreaterThan(0, $checked);
    }

    /**
     * @return list<class-string>
     */
    private static function classes(): array
    {
        $classes = [];
        $files   = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::SOURCES, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || !\str_ends_with($file->getFilename(), self::PHP_FILE) || \str_contains($file->getPathname(), '/config/')) {
                continue;
            }

            $class = self::NAMESPACE . \str_replace('/', '\\', \substr($file->getPathname(), \strlen(self::SOURCES) + 1, -\strlen(self::PHP_FILE)));
            if (\class_exists($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }
}
