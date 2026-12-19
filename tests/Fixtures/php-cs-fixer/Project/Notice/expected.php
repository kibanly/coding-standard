<?php

declare(strict_types=1);

namespace App\Domain;

final class Notice implements \Stringable
{
    public function __construct(
        private string $text,
        private ?string $title = null
    ) {}

    public function heading(string $default): string
    {
        $title = $this->title;
        $title ??= $default;

        return $this->title ?? $title;
    }

    public function words(): array
    {
        [$first, $second] = \explode(' ', $this->text, 2);

        if ('' === $first) {
            return [];
        }

        return '' === $second ? [] : [$first, $second];
    }

    public function body(): string
    {
        return <<<EOD
            Notice: {$this->text}
            EOD;
    }

    public function __toString(): string
    {
        return $this->text;
    }
}
