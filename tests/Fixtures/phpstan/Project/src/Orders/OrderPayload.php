<?php

declare(strict_types=1);

namespace App\Orders;

final class OrderPayload
{
    public function __construct(
        private readonly string $json,
    ) {}

    public function toJson(): string
    {
        var_dump($this->json);
        $payload = json_decode($this->json, associative: true);

        return var_export($payload, return: true) . json_encode($payload, flags: \JSON_THROW_ON_ERROR);
    }
}
