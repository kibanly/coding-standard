<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderLimits
{
    public const int MAX_LINES  = 50;
    public const int maxGifts   = 3;
    public const MAX_DISCOUNTS = 2;
}
