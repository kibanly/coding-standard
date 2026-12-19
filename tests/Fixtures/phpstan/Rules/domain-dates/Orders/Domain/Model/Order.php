<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

use DateTimeImmutable;

final class Order
{
    public function dates(\DateTimeInterface $at): array
    {
        return [
            new \DateTime(),
            new DateTimeImmutable('tomorrow'),
            \DateTimeImmutable::createFromFormat('Y-m-d', '2026-12-15'),
            date_create(),
            \date_create_immutable_from_format('Y-m-d', '2026-12-15'),
            $at->format('Y-m-d'),
            new \ArrayObject(),
            \DateTime::getLastErrors(),
        ];
    }
}
