<?php

declare(strict_types=1);

namespace App\Constants;

trait Limits
{
    public const MAX_LINES = 50;
}

final class Order
{
    use Limits;

    public const int MAX_GIFTS = 3;
    public const MAX_DISCOUNTS = 2;
}

final class Invoice
{
    use Limits;
}

interface Channel
{
    public const WEB = 'web';
}
