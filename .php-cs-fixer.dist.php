<?php

declare(strict_types=1);

use Kibanly\CodingStandard\PhpCsFixer\StandardSet;
use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$finder = Finder::create()
    ->in(__DIR__)
    ->exclude(['var', 'vendor', 'tests/Fixtures'])
    ->notPath(['tests/bootstrap.php'])
    ->ignoreDotFiles(ignoreDotFiles: false)
    ->ignoreVCSIgnored(ignoreVCSIgnored: true);

return new Config()
    ->setRiskyAllowed(true)
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setUsingCache(true)
    ->setCacheFile('.php-cs-fixer.cache')
    ->setFinder($finder)
    ->registerCustomRuleSets([new StandardSet()])
    ->setRules([StandardSet::NAME => true]);
