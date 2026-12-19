<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderSummary
{
    public function __construct(private readonly string $number) {}

    public function number(): string
    {
        return $this->number;
    }
}
