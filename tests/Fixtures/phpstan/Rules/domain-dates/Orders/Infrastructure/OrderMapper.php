<?php

declare(strict_types=1);

namespace App\Orders\Infrastructure;

final class OrderMapper
{
    public function createdAt(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value);
    }
}
