<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan;

/**
 * What extensions.php computes from the project (Messenger's wrappers, Doctrine's types...), as a config file named
 * after its contents. PHPStan caches its container by the hash of each config file, not by what a .php one returns, so
 * a value that changes with the project's code would stay frozen in the cache; a file whose name and contents change
 * with it rebuilds the container.
 */
final class ComputedConfig
{
    private const string DIRECTORY      = '%s/kibanly-coding-standard-%d';
    private const int PRIVATE_DIRECTORY = 0o700;
    private const int OTHERS_ACCESS     = 0o077;
    private const string NOT_OWNED      = '%s is not the current user\'s: PHPStan would run a configuration someone else wrote.';
    private const string NOT_CREATED    = 'PHPStan cannot create %s for the configuration it computes from the project.';
    private const string UNKNOWN_USER   = 'The user running PHPStan is unknown: install PHP\'s posix extension.';
    private const string FILE           = '%s/phpstan-%s.php';
    private const string HASH           = 'xxh128';
    private const int RANDOM_BYTES      = 4;

    /**
     * @param array<string, mixed> $config
     */
    public static function file(array $config): string
    {
        $code      = '<?php return ' . \var_export($config, return: true) . ';' . \PHP_EOL;
        $directory = self::directory();
        $hash      = \hash(self::HASH, $code);
        $file      = \sprintf(self::FILE, $directory, $hash);
        // Its contents checked too: one left empty or cut short by a full disk is written again
        if (!\is_file($file) || \hash_file(self::HASH, $file) !== $hash) {
            // Written whole and then renamed, as other PHPStan processes may load the configuration at the same time
            $temporary = $file . '.' . \bin2hex(\random_bytes(self::RANDOM_BYTES));
            if (\strlen($code) !== \file_put_contents($temporary, $code) || !\rename($temporary, $file)) {
                @\unlink($temporary);

                throw new \RuntimeException(\sprintf(self::NOT_CREATED, $file));
            }
        }

        return $file;
    }

    /**
     * The current user's own folder of the temporary one: in a shared one (/tmp), another user could write the file
     * PHPStan loads as configuration, and run code as whoever runs PHPStan.
     */
    private static function directory(): string
    {
        $directory = \sprintf(self::DIRECTORY, \sys_get_temp_dir(), self::userId());
        if (!\is_dir($directory)) {
            @\mkdir($directory, self::PRIVATE_DIRECTORY);
        }

        if (!\is_dir($directory)) {
            throw new \RuntimeException(\sprintf(self::NOT_CREATED, $directory));
        }

        if (\fileowner($directory) !== self::userId() || 0 !== (\fileperms($directory) & self::OTHERS_ACCESS)) {
            throw new \RuntimeException(\sprintf(self::NOT_OWNED, $directory));
        }

        return $directory;
    }

    /**
     * The user running PHPStan; getmyuid() is the owner of the script, not who runs it.
     */
    private static function userId(): int
    {
        $userId = \function_exists('posix_geteuid') ? \posix_geteuid() : \getmyuid();

        return false !== $userId ? $userId : throw new \RuntimeException(self::UNKNOWN_USER);
    }
}
