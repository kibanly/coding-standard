<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * @readonly
 */
final class Token
{
    public function __construct(public string $value)
    {
    }

    public static function pin(): self
    {
        return new self((string) mt_rand(1000, 9999));
    }

    public function save(string $file): void
    {
        file_put_contents($file, $this->value);
        chmod($file, 0600);
    }
}
