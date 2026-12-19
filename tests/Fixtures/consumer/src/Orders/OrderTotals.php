<?php

declare(strict_types=1);

namespace App\Orders;

class OrderTotals
{
    public const LIMIT = 10;

    public function total(array $lines): int
    {
        var_dump($lines);

        return array(1)[0] + self::LIMIT;
    }
}
