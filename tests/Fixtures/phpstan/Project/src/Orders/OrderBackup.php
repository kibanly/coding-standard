<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderBackup
{
    public function list(): string
    {
        return (string) `ls`;
    }
}
