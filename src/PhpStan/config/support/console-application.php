<?php

declare(strict_types=1);

use Kibanly\CodingStandard\PhpStan\SymfonyProject;
use Symfony\Bundle\FrameworkBundle\Console\Application;

return new Application(SymfonyProject::kernel());
