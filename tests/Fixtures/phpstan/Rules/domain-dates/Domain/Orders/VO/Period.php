<?php

declare(strict_types=1);

namespace App\Domain\Orders\VO;

final class Period
{
    public function start(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
