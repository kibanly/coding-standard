<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderLines
{
    /**
     * @param list<string> $codes
     *
     * @return array<int, string>
     */
    public function codes(array $codes): array
    {
        return \array_filter($codes);
    }
}
