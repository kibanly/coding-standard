<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderTotals
{
    /** @var array<string, int> */
    private array $totals = [];

    public function byCurrency(): array
    {
        /** @var array<mixed> $totals */
        $totals = $this->totals;

        return $totals;
    }
}
