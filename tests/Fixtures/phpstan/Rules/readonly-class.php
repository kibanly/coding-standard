<?php

declare(strict_types=1);

namespace App\ReadonlyClass;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

// Reported

final class Handler
{
    public function __construct(private readonly \Countable $collection) {}

    public function __invoke(): int
    {
        return \count($this->collection);
    }
}

final class Query
{
    private readonly string $id;
    private string $name;

    public function __construct(string $id, string $name)
    {
        $this->id   = $id;
        $this->name = $name;
    }
}

final class OnlyAssignedInTheConstructor
{
    private string $id;

    public function __construct(string $id, private int $amount)
    {
        $this->id = $id;
    }
}

final class PublicDto
{
    public function __construct(
        public readonly string $name,
        public readonly ?int $age = null,
    ) {}
}

final class ProtectedReadonly
{
    public function __construct(protected readonly string $name) {}
}

trait HasReadonlyName
{
    private readonly string $name;
}

final class WithReadonlyTrait
{
    use HasReadonlyName;

    public function __construct(string $name, private readonly int $age)
    {
        $this->name = $name;
    }
}

#[\Attribute]
final class WithInterfaceAndConstants implements \Countable
{
    public const int LIMIT = 10;

    public function __construct(private readonly int $count) {}

    public function count(): int
    {
        return \min($this->count, self::LIMIT);
    }
}

final class InitializedLater
{
    private readonly string $value;

    public function value(): string
    {
        $this->value = 'x';

        return $this->value;
    }
}

#[ORM\Entity]
final class Customer
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private readonly int $id;

    public function __construct(#[ORM\Column] private readonly string $name) {}
}

// Not reported

final readonly class AlreadyReadonly
{
    public function __construct(private string $id) {}
}

final class Changed
{
    private string $name;

    public function __construct(private readonly string $id)
    {
        $this->name = $id;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }
}

class NotFinal
{
    public function __construct(private readonly string $id) {}
}

abstract class AbstractOne
{
    public function __construct(private readonly string $id) {}
}

final class WithStatic
{
    private static int $count = 0;

    public function __construct(private readonly string $id) {}
}

#[\AllowDynamicProperties]
final class Dynamic
{
    public function __construct(private readonly string $id) {}
}

final class WithoutProperties
{
    public function __invoke(): void {}
}

abstract class Base {}

final class Child extends Base
{
    public function __construct(private readonly string $id) {}
}

final class NotFound extends \RuntimeException
{
    public function __construct(private readonly string $id)
    {
        parent::__construct($id);
    }
}

trait HasMutableName
{
    private string $name = '';
}

final class WithMutableTrait
{
    use HasMutableName;

    public function __construct(private readonly int $age) {}
}

final class PublicMutable
{
    public function __construct(public string $name) {}
}

final class Untyped
{
    private $name;

    public function __construct(private readonly string $id)
    {
        $this->name = $id;
    }
}

final class WithDefault
{
    private string $name = 'x';

    public function __construct(private readonly string $id) {}
}

final class Hooked
{
    public function __construct(private readonly string $first) {}

    public string $full {
        get => $this->first . '!';
    }
}

final class WithCollection
{
    private Collection $items;

    public function __construct(private readonly string $id)
    {
        $this->items = new ArrayCollection();
    }
}

#[ORM\Entity]
final class Versioned
{
    #[ORM\Version, ORM\Column]
    private int $version;

    public function __construct(#[ORM\Id, ORM\Column] private readonly string $id) {}
}

final class DynamicWrite
{
    public function __construct(private readonly string $id, string $name)
    {
        $this->{$name} = $id;
    }
}

final class CallsItsConstructorAgain
{
    public function __construct(private readonly string $id) {}

    public function reset(): void
    {
        $this->__construct('x');
    }
}

final class Factory
{
    public function create(): object
    {
        return new class('x') {
            public function __construct(private readonly string $id) {}
        };
    }
}

enum Status: string
{
    case Paid = 'paid';
}

interface Named
{
    public const string NAME = 'name';
}
