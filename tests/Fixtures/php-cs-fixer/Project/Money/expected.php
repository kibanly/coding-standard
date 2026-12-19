<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Money implements \Stringable, \JsonSerializable
{
    use RoundsCents;

    public const string EURO = 'EUR';
    public const int SCALE   = 100;

    public function __construct(
        public int $cents,
        public string $currency,
    ) {}

    public function jsonSerialize(): array
    {
        return ['cents' => $this->cents, 'currency' => $this->currency];
    }

    public function __toString(): string
    {
        return $this->cents . ' ' . $this->currency;
    }
}
