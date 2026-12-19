<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderCoupon
{
    public function code(string $code): string
    {
        $normalized = \strtoupper($code);

        return $code ?? 'NONE';
    }
}
