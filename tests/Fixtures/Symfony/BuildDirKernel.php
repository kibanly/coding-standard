<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\Tests\Fixtures\Symfony;

use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpKernel\Kernel;

/**
 * A kernel that builds outside var/cache, as some Docker images do.
 */
final class BuildDirKernel extends Kernel
{
    #[\Override]
    public function registerBundles(): iterable
    {
        return [];
    }

    #[\Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
    }

    #[\Override]
    public function getBuildDir(): string
    {
        return \sys_get_temp_dir() . '/coding-standard-build/' . $this->environment;
    }
}
