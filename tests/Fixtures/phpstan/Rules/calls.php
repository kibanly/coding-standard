<?php

declare(strict_types=1);

namespace App\Calls;

/**
 * @param array<mixed> $data
 */
function calls(array $data, bool $flag): void
{
    var_dump($data);
    \App\Util\legacyHelper();
    print_r($data, true);
    print_r($data);
    unserialize('x', ['allowed_classes' => false]);
    unserialize('x', ['allowed_classes' => [\stdClass::class]]);
    unserialize('x', []);
    unserialize('x', ['allowed_classes' => true]);
    unserialize('x', ['allowed_classes' => $flag]);
    phpinfo();
    eval('$data = 1;');
}

function ends(): void
{
    exit(1);
}

function dies(): void
{
    die;
}

/**
 * @param list<string> $data
 */
function byName(array $data): void
{
    $run = 'shell_exec';
    $run('ls');
    \array_map('var_dump', $data);
    \call_user_func('shell_exec', 'ls');
    \call_user_func(callback: 'shell_exec');
    \array_map('strtoupper', $data);
    \usort($data, 'strcmp');
    if (\function_exists('var_dump') && \in_array('shell_exec', $data, true)) {
        echo \strtoupper('shell_exec');
    }
}

final class Report
{
    use \App\Legacy\ReportingTrait;
}

final class Pipeline
{
    public function __construct(?callable $step = null, string $name = '')
    {
    }

    public function map(callable $step): self
    {
        return $this;
    }

    public static function each(callable ...$steps): self
    {
        return new self();
    }

    public function describe(string $name): string
    {
        return $name;
    }
}

function methods(Pipeline $pipeline, ?Pipeline $maybe): void
{
    $pipeline->map('var_dump');
    $maybe?->map(step: 'shell_exec');
    Pipeline::each('strtoupper', 'shell_exec');
    new Pipeline('var_dump', 'shell_exec');
    \Closure::fromCallable('shell_exec');
    $pipeline->describe('shell_exec');
    $pipeline->map(...);
    $pipeline->map('strtoupper');
    new class('var_dump') {
        public function __construct(callable $step)
        {
        }
    };
}
