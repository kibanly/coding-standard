<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\Configuration;
use Doctrine\ORM\Decorator\EntityManagerDecorator;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;

// The project's EntityManager, as doctrine.objectManagerLoader returns it: with PHP's native lazy objects, or with the
// proxies, whose configuration it reports (the proxies themselves need symfony/var-exporter 7, which this library
// does not install)
$configuration = ORMSetup::createAttributeMetadataConfig([__DIR__], true);
$configuration->enableNativeLazyObjects(true);
$entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $configuration), $configuration);
if ((bool) getenv('NATIVE_LAZY_OBJECTS')) {
    return $entityManager;
}

return new class($entityManager) extends EntityManagerDecorator {
    public function getConfiguration(): Configuration
    {
        $configuration = clone parent::getConfiguration();
        $configuration->enableNativeLazyObjects(false);

        return $configuration;
    }
};
