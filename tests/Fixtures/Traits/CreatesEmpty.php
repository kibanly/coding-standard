<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\Fixtures\Traits;

/**
 * A trait outside the analysed files, as one of vendor/, whose named constructor assigns nothing.
 */
trait CreatesEmpty
{
    public static function empty(): static
    {
        return new static();
    }
}
