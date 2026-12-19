<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

final class OrderWindow
{
    /** @var \DateTimeImmutable */
    private \DateTimeImmutable $closesAt;

    public function __construct(private readonly \DateTimeImmutable $opensAt)
    {
        $this->closesAt = $opensAt;
    }

    /**
     * @param \DateTimeImmutable $at
     */
    public function contains(\DateTimeImmutable $at): bool
    {
        return $at >= $this->opensAt && $at <= $this->closesAt;
    }

    public function now(): \DateTimeInterface
    {
        return new class extends \DateTimeImmutable {};
    }
}
