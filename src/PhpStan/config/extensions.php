<?php

declare(strict_types=1);

use Kibanly\CodingStandard\PhpStan\ComputedConfig;
use Kibanly\CodingStandard\PhpStan\Symfony\HandleTraitWrappers;
use Kibanly\CodingStandard\PhpStan\SymfonyProject;

$includes   = [];
$parameters = [];
$services   = [];
$symfonyApp = SymfonyProject::isApplication();

if ($symfonyApp && SymfonyProject::isInstalled('phpstan/phpstan-symfony')) {
    $includes[]            = __DIR__ . '/rules/symfony.neon';
    $parameters['symfony'] = ['containerXmlPath' => SymfonyProject::containerXmlPath()];
    $wrappers              = HandleTraitWrappers::in(getcwd() . '/src');
    if ([] !== $wrappers) {
        $parameters['symfony']['messenger'] = ['handleTraitWrappers' => $wrappers];
    }
}

if ($symfonyApp && SymfonyProject::isInstalled('phpstan/phpstan-doctrine', '2.0.28') && SymfonyProject::isInstalled('doctrine/doctrine-bundle')) {
    $includes[] = __DIR__ . '/rules/doctrine.neon';
    foreach (SymfonyProject::customDoctrineTypes() as $type) {
        $services[] = [
            'factory'   => 'PHPStan\Type\Doctrine\Descriptors\ReflectionDescriptor',
            'arguments' => [$type],
            'tags'      => ['phpstan.doctrine.typeDescriptor'],
        ];
    }
}

if (SymfonyProject::isInstalled('laravel/framework') && SymfonyProject::isInstalled('larastan/larastan', '3.12')) {
    $includes[] = __DIR__ . '/rules/laravel.neon';
}

$controllers = ['symfony/framework-bundle' => 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController', 'laravel/framework' => 'Illuminate\Routing\Controller'];
foreach ($controllers as $package => $controller) {
    if (SymfonyProject::isInstalled($package)) {
        $parameters['extra']['naming']['suffixes'][$controller] = 'Controller';
    }
}

if (SymfonyProject::isInstalled('laravel/framework') && is_file(getcwd() . '/app/Http/Controllers/Controller.php')) {
    $parameters['extra']['naming']['suffixes']['App\Http\Controllers\Controller'] = 'Controller';
}

if ([] !== $parameters || [] !== $services) {
    $includes[] = ComputedConfig::file(['parameters' => $parameters, 'services' => $services]);
}

return ['includes' => $includes];
