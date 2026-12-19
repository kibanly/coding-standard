<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\PhpStan;

/**
 * The identifiers of a rule's errors, which RuleTestCase::analyse() does not check: a project ignores an error and
 * puts it in its baseline by them, so a renamed one would break both without a word.
 *
 * @phpstan-require-extends \PHPStan\Testing\RuleTestCase
 */
trait ErrorIdentifiers
{
    /**
     * Every error of the files has one of the identifiers, and each of them comes up.
     *
     * @param list<string> $files
     * @param list<string> $identifiers
     */
    private function assertIdentifiers(array $files, array $identifiers): void
    {
        $found = [];
        foreach ($this->gatherAnalyserErrors($files) as $error) {
            $found[] = (string) $error->getIdentifier();
        }

        $found = \array_values(\array_unique($found));
        \sort($found);
        \sort($identifiers);

        self::assertSame($identifiers, $found);
    }
}
