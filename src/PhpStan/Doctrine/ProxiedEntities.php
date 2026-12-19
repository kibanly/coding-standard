<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpStan\Doctrine;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Entity;
use PHPStan\DependencyInjection\Container;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Doctrine\ObjectMetadataResolver;

/**
 * The Doctrine entities the ORM extends with a proxy, which cannot be final: all of them, unless the project enables PHP
 * 8.4's native lazy objects (ORM 3.4 or later), which do not extend the class. Read from the project's real mapping (XML or
 * attributes) through phpstan-doctrine's ObjectMetadataResolver (its @api methods) and its doctrine.objectManagerLoader.
 * Without the loader only the #[Entity] attribute tells an entity, so one mapped in XML is not seen, and the native
 * lazy objects are taken as off, as there is no configuration to read them from.
 */
final readonly class ProxiedEntities
{
    public function __construct(private ?ObjectMetadataResolver $resolver) {}

    /**
     * phpstan-doctrine's resolver when the project has the extension, or none.
     */
    public static function fromContainer(Container $container): self
    {
        if (!\class_exists(ObjectMetadataResolver::class) || [] === $container->findServiceNamesByType(ObjectMetadataResolver::class)) {
            return new self(null);
        }

        return new self($container->getByType(ObjectMetadataResolver::class));
    }

    public function isProxied(ClassReflection $class): bool
    {
        if (null === $this->entityManager()) {
            return [] !== $class->getNativeReflection()->getAttributes(Entity::class);
        }

        $metadata = $this->resolver?->getClassMetadata($class->getName());
        // Embeddables and mapped superclasses are never proxied: only the entities that extend them are
        if (null === $metadata || $metadata->isEmbeddedClass || $metadata->isMappedSuperclass) {
            return false;
        }

        return !$this->hasNativeLazyObjects();
    }

    /**
     * Whether an entity mapped only in XML can go unseen: the project has the ORM and phpstan-doctrine, but no
     * doctrine.objectManagerLoader.
     */
    public function isMappingPartial(): bool
    {
        return null !== $this->resolver && \interface_exists(EntityManagerInterface::class) && null === $this->entityManager();
    }

    /**
     * Read from the project's EntityManager (ORM 3.4 or later): without the loader there is none to read.
     */
    private function hasNativeLazyObjects(): bool
    {
        $configuration = $this->entityManager()?->getConfiguration();

        // @phpstan-ignore function.alreadyNarrowedType (ORM 2 and 3.0 to 3.3, which a project may have, do not have them)
        return null !== $configuration && \method_exists($configuration, 'isNativeLazyObjectsEnabled') && $configuration->isNativeLazyObjectsEnabled();
    }

    private function entityManager(): ?EntityManagerInterface
    {
        $objectManager = $this->resolver?->getObjectManager();

        return $objectManager instanceof EntityManagerInterface ? $objectManager : null;
    }
}
