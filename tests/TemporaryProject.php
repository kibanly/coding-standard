<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests;

/**
 * A throwaway PHP 8.5 project in the system's temporary folder, to run the tools on as a project would.
 */
final readonly class TemporaryProject
{
    private const string LIBRARY_DIR  = __DIR__ . '/..';
    private const string STRICT_TYPES = 'declare(strict_types=1);';

    public string $dir;

    public function __construct()
    {
        $this->dir = \sys_get_temp_dir() . '/coding-standard-' . \bin2hex(\random_bytes(6));
        \mkdir($this->dir . '/src', recursive: true);
        \mkdir($this->dir . '/tests');
        // PHPStan takes the PHP version from require.php.
        \file_put_contents($this->dir . '/composer.json', \json_encode(['require' => ['php' => '>=8.5']], \JSON_THROW_ON_ERROR));
    }

    public function addFile(string $path, string $fixture): string
    {
        $file = $this->dir . '/' . $path;
        if (!\is_dir(\dirname($file))) {
            \mkdir(\dirname($file), recursive: true);
        }
        \copy($fixture, $file);

        return $file;
    }

    /**
     * A PHP config file of the fixtures, in the project's root, that loads the library first.
     */
    public function addPhpConfig(string $fixture): string
    {
        $file     = $this->dir . '/' . \basename($fixture);
        $autoload = \var_export(\realpath(self::LIBRARY_DIR . '/vendor/autoload.php'), return: true);
        $config   = (string) \file_get_contents($fixture);
        \file_put_contents($file, \str_replace(self::STRICT_TYPES, self::STRICT_TYPES . "\n\nrequire {$autoload};", $config));

        return $file;
    }

    /**
     * Runs one of the library's tools (bin/<tool>) from the project's folder, with the PHP that runs the tests, not
     * the first php of the PATH.
     *
     * @param list<string>          $arguments
     * @param array<string, string> $env       variables added to the environment
     *
     * @return array{int, string} the exit code and the output
     */
    public function run(string $tool, array $arguments, array $env = []): array
    {
        $binary = \realpath(self::LIBRARY_DIR . '/bin/' . $tool);
        if (false === $binary) {
            throw new \RuntimeException(\sprintf('The library has no bin/%s: run composer install.', $tool));
        }

        $command = \implode(' ', \array_map(\escapeshellarg(...), [\PHP_BINARY, $binary, ...$arguments]));
        $process = \proc_open($command . ' 2>&1', [1 => ['pipe', 'w']], $pipes, $this->dir, [...\getenv(), ...$env]);
        \assert(\is_resource($process));
        $output = (string) \stream_get_contents($pipes[1]);
        \fclose($pipes[1]);

        return [\proc_close($process), $output];
    }

    public function remove(): void
    {
        \exec('rm -rf ' . \escapeshellarg($this->dir));
    }
}
