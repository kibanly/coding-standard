<?php

declare(strict_types=1);

namespace App\Readonly;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

final class Order
{
    private string $number;
    private int $lines = 0;
    private ?string $note;
    private array $tags;
    private array $codes;
    private string $status;
    private string $total;
    private Collection $items;
    private \ArrayObject $index;
    private string $twice;
    private string $looped;
    private string $closured;
    private string $later;
    private string $byReference;
    private string $unset;
    protected string $protected;
    public string $public;
    private static string $static;
    private readonly string $readonly;
    private $untyped;

    public function __construct(
        private string $customer,
        private string $promotedChanged,
        string $number,
        array $codes,
    ) {
        $this->number = $number;
        $this->note   = null;
        $this->tags[] = 'new';
        $this->codes  = $codes;
        $this->status = 'open';
        $this->total  = '0';
        $this->items  = new ArrayCollection();
        $this->index  = new \ArrayObject();
        $this->twice  = 'a';
        if ('' === $number) {
            $this->twice = 'b';
        }
        foreach ($codes as $code) {
            $this->looped = $code;
        }
        $assign = function (): void {
            $this->closured = 'x';
        };
        $assign();
        $this->later       = 'x';
        $this->byReference = 'x';
        $this->unset       = 'x';
        $this->protected   = 'x';
        $this->public      = 'x';
        $this->readonly    = 'x';
        $this->untyped     = 'x';
        self::$static      = 'x';
    }

    public function close(): void
    {
        $this->status = 'closed';
        $this->total .= '0';
        ++$this->lines;
        $this->promotedChanged = 'x';
        $this->codes[] = 'closed';
        $this->index['closed'] = true;
        $reference = &$this->byReference;
        unset($this->unset);
    }

    public function with(string $later): self
    {
        $clone        = clone $this;
        $clone->later = $later;

        return $clone;
    }
}

final class Invoice
{
    private string $number;

    private function __construct()
    {
    }

    public static function create(string $number): self
    {
        $invoice         = new self();
        $invoice->number = $number;

        return $invoice;
    }
}

final class Settings
{
    private string $name;
    private string $other;

    public function __construct(string $name, string $property)
    {
        $this->name      = $name;
        $this->other     = 'x';
        $this->$property = 'y';
    }
}

final readonly class Money
{
    public function __construct(private int $amount)
    {
    }
}

trait Named
{
    private string $name;

    public function __construct(string $name)
    {
        $this->name = $name;
    }
}

final class Customer
{
    use Named;
}

final class Cart
{
    /** @var array<string, int> */
    private array $items;
    /** @var array<string, int> */
    private array $totals;
    /** @var array<string, int> */
    private array $limits;
    /** @var list<int> */
    private array $pair;
    private int $count;

    public function __construct()
    {
        $this->items  = [];
        $this->totals = [];
        $this->limits = [];
        $this->pair   = [1, 2];
        $this->count  = 0;
    }

    public function double(): void
    {
        foreach ($this->items as &$quantity) {
            $quantity *= 2;
        }
    }

    public function total(): void
    {
        $total = &$this->totals['all'];
        ++$total;
    }

    /**
     * @return array<string, int>
     */
    public function &limits(): array
    {
        return $this->limits;
    }

    public function first(): void
    {
        [&$first] = $this->pair;
        ++$first;
    }

    public function counter(): \Closure
    {
        return fn &(): int => $this->count;
    }
}

final class Counter
{
    /**
     * @param array<int> $values
     */
    public function __construct(private array &$values)
    {
    }
}

final class Dto
{
    public string $label = '';
}

final class Label
{
    private string $label;

    public function __construct(Dto $dto)
    {
        $this->label = 'x';
        $dto->label  = 'y';
        $object      = new \stdClass();
        $name        = 'z';
        $object->{$name} = 1;
    }
}

final class Post
{
    #[\Doctrine\ORM\Mapping\Version, \Doctrine\ORM\Mapping\Column]
    private int $version;

    #[\Doctrine\ORM\Mapping\Column(generated: 'ALWAYS')]
    private string $slug;

    public function __construct()
    {
        $this->version = 1;
        $this->slug    = '';
    }
}
