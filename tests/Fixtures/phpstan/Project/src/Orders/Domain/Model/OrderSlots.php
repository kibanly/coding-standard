<?php

declare(strict_types=1);

namespace App\Orders\Domain\Model;

final class MorningSlot
{
    public function __construct(private readonly \DateTimeImmutable $at) {}

    public function at(): string
    {
        return $this->at->format('H:i');
    }
}

final class EveningSlot
{
    public function __construct(private readonly \DateTimeImmutable $at) {}

    public function at(): string
    {
        return $this->at->format('H:i');
    }
}

abstract class Slot
{
    public function __construct(protected readonly \DateTimeImmutable $day) {}
}

final class NightSlot extends Slot
{
    public function __construct(\DateTimeImmutable $day)
    {
        parent::__construct($day);
    }

    /**
     * @return list<object>
     */
    public function runners(): array
    {
        return [
            new class {
                public function run(\DateTimeImmutable $day): void {}
            },
            new class {
                public function run(\DateTimeImmutable $day): void {}
            },
        ];
    }
}
