<?php

declare(strict_types=1);

namespace App\Domain;

final class Column
{
    use VarcharTrait;

    public const int MAX_LENGTH = 128;
    public const int MIN_LENGTH = 1;

    private string $name;
    private int $length;

    public function __construct(string $name, int $length)
    {
        $this->name   = $name;
        $this->length = $length;
    }
}

final class Grouped
{
    use SoftDeletes;
    use Timestamps;
    use Versioned {
        Versioned::version insteadof Timestamps;
    }

    public const string FIRST  = 'first';
    public const string SECOND = 'second';

    /** The third one */
    public const string THIRD = 'third';

    #[Deprecated]
    public const string FOURTH = 'fourth';

    // A comment about the properties
    private string $first  = '';
    private string $second = '';

    /** @var list<string> */
    private array $tags = [];

    private static int $count = 0;
}

final class OnlyConstants
{
    public const int A     = 1;
    public const int B     = 2;
    public const array MAP = [
        'a' => self::A,
        'b' => self::B,
    ];
    public const int AFTER_MAP = 3;
}

final class OnlyProperties
{
    private int $a = 1;
    private int $b = 2;
}

final class TraitsAndProperties
{
    use Timestamps;

    private int $a = 1;
}

final readonly class Promoted
{
    use Timestamps;

    private const string PREFIX = 'p';

    public function __construct(private string $id) {}
}

abstract class Shape
{
    protected const int SIDES = 0;

    protected int $size = 0;

    abstract public function area(): float;
}

interface Sized
{
    public const int SMALL = 1;
    public const int LARGE = 2;

    public function size(): int;
}

trait Timestamps
{
    use Clock;

    private ?\DateTimeImmutable $createdAt = null;
    private ?\DateTimeImmutable $updatedAt = null;
}

enum Size: int
{
    use Labels;

    case Small = 1;
    case Large = 2;

    public const self DEFAULT = self::Small;
}

final class Hooks
{
    public const string SEPARATOR = ' ';

    public string $first = '';
    public string $full {
        get => $this->first . self::SEPARATOR;
    }
    public string $last = '';
}

final class Factory
{
    public function create(): object
    {
        return new class {
            use Timestamps;

            public const int A = 1;

            private int $b = 2;
        };
    }
}

final class Handler implements \Stringable
{
    public function __construct() {}

    public function __invoke(): string
    {
        return $this->name();
    }

    public function name(): string
    {
        return 'handler';
    }

    public function __toString(): string
    {
        return self::class;
    }

    public function __get(string $name): mixed
    {
        return null;
    }
}
