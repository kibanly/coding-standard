<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

use App\Orders\Infrastructure\PlacedAt;

final class OrderPlacement
{
    private ?\DateTimeImmutable $placedAt = null;

    public function place(): void
    {
        $this->placedAt = new \DateTimeImmutable();
    }

    public function placedAt(): ?\DateTimeImmutable
    {
        return $this->placedAt;
    }

    public function reschedule(\DateTimeImmutable $at): void
    {
        $this->placedAt = $at;
    }

    public function nextDay(): \DateTimeInterface
    {
        return new PlacedAt('tomorrow');
    }

    public function isPlaced(mixed $at): bool
    {
        return $at instanceof \DateTimeImmutable;
    }
}
