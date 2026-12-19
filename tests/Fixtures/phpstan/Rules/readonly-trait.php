<?php

declare(strict_types=1);

namespace App\ReadonlyTrait;

trait BasketHelpers
{
    public function clear(): void
    {
        unset($this->items);
    }

    public function double(): void
    {
        foreach ($this->lines as &$line) {
            $line *= 2;
        }
    }

    public function &tags(): array
    {
        return $this->tags;
    }
}

final class Basket
{
    use BasketHelpers;

    /** @var list<string> */
    private array $items;

    /** @var list<int> */
    private array $lines;

    /** @var list<string> */
    private array $tags;

    private string $owner;

    /**
     * @param list<string> $items
     * @param list<int>    $lines
     * @param list<string> $tags
     */
    public function __construct(array $items, array $lines, array $tags, string $owner)
    {
        $this->items = $items;
        $this->lines = $lines;
        $this->tags  = $tags;
        $this->owner = $owner;
    }
}

trait Restarts
{
    public function restart(): void
    {
        $this->__construct('again');
    }
}

final class Session
{
    use Restarts;

    private string $token;

    public function __construct(string $token)
    {
        $this->token = $token;
    }
}

final class Shelf
{
    use \Kibanly\CodingStandard\Tests\Fixtures\Traits\ClearsItems;

    /** @var list<string> */
    private array $items;

    /**
     * @param list<string> $items
     */
    public function __construct(array $items)
    {
        $this->items = $items;
    }
}
