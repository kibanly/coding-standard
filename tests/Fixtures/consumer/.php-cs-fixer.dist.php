<?php

declare(strict_types=1);

use Kibanly\CodingStandard\PhpCsFixer\StandardSet;
use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$finder = new Finder()
    ->in(__DIR__)
    ->exclude(['config', 'public', 'var', 'vendor'])
    ->notPath(['tests/bootstrap.php'])
    ->ignoreVCSIgnored(ignoreVCSIgnored: true)
    ->ignoreDotFiles(ignoreDotFiles: false);

return new Config()
    ->setRiskyAllowed(true)
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setCacheFile(__DIR__ . '/var/.php-cs-fixer.cache')
    ->setFinder($finder)
    ->registerCustomRuleSets([new StandardSet()])
    ->setRules([StandardSet::NAME => true]);
