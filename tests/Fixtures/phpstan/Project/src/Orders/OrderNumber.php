<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderNumber
{
    private string $value;

    private function __construct()
    {
    }

    public static function fromString(string $value): self
    {
        $number        = new self();
        $number->value = $value;

        return $number;
    }

    public function value(): string
    {
        return $this->value;
    }
}
