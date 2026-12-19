<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\Fixtures\Traits;

/**
 * A trait outside the analysed files, as one of vendor/: PHPStan's parser would leave out the body of its method.
 */
trait ClearsItems
{
    public function clear(): void
    {
        unset($this->items);
    }
}
