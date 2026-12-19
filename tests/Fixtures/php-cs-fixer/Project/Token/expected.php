<?php

declare(strict_types=1);

namespace App\Domain;

final readonly class Token
{
    public function __construct(public string $value) {}

    public static function pin(): self
    {
        return new self((string) \random_int(1000, 9999));
    }

    public function save(string $file): void
    {
        \file_put_contents($file, $this->value);
        \chmod($file, 0o600);
    }
}
