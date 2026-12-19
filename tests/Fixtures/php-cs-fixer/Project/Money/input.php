<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Money implements \Stringable, \JsonSerializable
{
    use RoundsCents;
    public const string EURO = 'EUR';

    public const int SCALE = 100;
    public function __construct(
        public readonly int $cents,
        public readonly string $currency,
    ) {}

    public function __toString(): string
    {
        return $this->cents . ' ' . $this->currency;
    }

    public function jsonSerialize(): array
    {
        $money = ['cents' => $this->cents, 'currency' => $this->currency];

        return $money;
    }
}
