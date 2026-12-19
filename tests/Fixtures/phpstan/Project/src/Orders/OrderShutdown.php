<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderShutdown
{
    public function abort(string $code): never
    {
        eval($code);
        exit(1);
    }
}
