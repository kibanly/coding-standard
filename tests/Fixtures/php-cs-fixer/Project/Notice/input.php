<?php

declare(strict_types=1);

namespace App\Domain;

final class Notice
{
    public function __construct(private string $text, private ?string $title = null)
    {
    }

    public function __toString(): string
    {
        return $this->text;
    }

    public function heading(string $default): string
    {
        $title = $this->title;
        $title = $title ?? $default;

        return isset($this->title) ? $this->title : $title;
    }

    public function words(): array
    {
        list($first, $second) = explode(' ', $this->text, 2);

        if ('' === $first) {
            return [
            ];
        }

        return $second === '' ? [ ] : [$first, $second];
    }

    public function body(): string
    {
        return <<<TXT
Notice: {$this->text}
TXT;
    }
}
