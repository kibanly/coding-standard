<?php

declare(strict_types=1);

namespace App\Legacy;

trait ReportingTrait
{
    public function environment(): void
    {
        phpinfo();
    }
}
