<?php

declare(strict_types=1);

namespace App\Calls;

function callables(): void
{
    $run = shell_exec(...);
    $run('ls');
    \array_map(var_dump(...), [1]);
    \array_map(\strtoupper(...), ['a']);
    $name = 'var_dump';
    $name(...);
}
