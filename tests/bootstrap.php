<?php

declare(strict_types=1);

/*
 * A temporary folder of each run's own (var/tmp/run-*), for the tests and the tools they run: the throwaway projects,
 * and the configuration PHPStan computes (ComputedConfig), which outside the tests is the user's, shared by their
 * projects. Made and removed by the first process, so two runs at once (the pre-commit hook and the IDE) do not clash;
 * the isolated tests and the tools inherit it. The folders of runs that were killed go after a day.
 */
const TEMPORARY_DIR = __DIR__ . '/../var/tmp';
const RUN_MARK      = 'CODING_STANDARD_TESTS_TMPDIR';
const RUN_FOLDER    = '/run-';
const STALE_AFTER   = 86400;

if (false === \getenv(RUN_MARK)) {
    foreach (\glob(TEMPORARY_DIR . RUN_FOLDER . '*') ?: [] as $stale) {
        if (\filemtime($stale) < \time() - STALE_AFTER) {
            \exec('rm -rf ' . \escapeshellarg($stale));
        }
    }

    $run = TEMPORARY_DIR . RUN_FOLDER . \bin2hex(\random_bytes(6));
    \mkdir($run, recursive: true);
    $run = (string) \realpath($run);
    \putenv('TMPDIR=' . $run);
    \putenv(RUN_MARK . '=' . $run);
    \register_shutdown_function(static fn () => \exec('rm -rf ' . \escapeshellarg($run)));
}

require __DIR__ . '/../vendor/autoload.php';
