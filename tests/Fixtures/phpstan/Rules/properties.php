<?php

declare(strict_types=1);

namespace App\Properties;

trait NameTrait
{
    protected string $value;

    private function __construct()
    {
    }

    public static function fromString(string $value): static
    {
        $name        = new static();
        $name->value = $value;

        return $name;
    }
}

final class CustomerName
{
    use NameTrait;
}

trait LabelTrait
{
    use NameTrait;
}

final class ProductLabel
{
    use LabelTrait;
}

final class Order
{
    private int $id;
    private string $note;

    private function __construct()
    {
    }

    public static function create(int $id): self
    {
        $order     = new Order();
        $order->id = $id;

        return $order;
    }
}

final class Invoice
{
    private string $number;

    public function duplicate(string $number): self
    {
        $copy         = new self();
        $copy->number = $number;

        return $copy;
    }
}

final class Refund
{
    private string $reason;

    public static function of(Invoice $invoice, string $reason): self
    {
        $refund         = new self();
        $other          = new \ArrayObject();
        $other->reason  = $reason;

        return $refund;
    }
}

final class Money
{
    private int $amount;
    private string $currency;

    private function __construct()
    {
    }

    public static function of(int $amount, bool $euros): self
    {
        $money = new self();
        if ($euros) {
            $money->amount = $amount;
        }

        $other           = new self();
        $other->currency = 'EUR';

        return $money;
    }
}

final class SearchKey
{
    use NameTrait;

    private string $preferredForm;

    public static function preferring(string $preferredForm, string $value): ?self
    {
        if ('' === $value) {
            return null;
        }

        $key                = self::fromString($value);
        $key->preferredForm = $preferredForm;

        return $key;
    }
}

final class Ticket
{
    private string $code;

    private function __construct()
    {
    }

    public static function of(string $code): self
    {
        $ticket       = new ticket();
        $ticket->code = $code;

        return $ticket;
    }
}

final class Discount
{
    private int $percent;

    private function __construct()
    {
    }

    public static function of(int $percent): self
    {
        $discount          = new self();
        $discount->percent = $percent;

        return $discount;
    }

    public static function none(): self
    {
        return new self();
    }
}

final class Coupon
{
    private string $code;

    public function __construct()
    {
    }

    public static function of(string $code): self
    {
        $coupon       = new self();
        $coupon->code = $code;

        return $coupon;
    }
}

final class Voucher
{
    private string $code;

    private function __construct()
    {
    }

    public static function of(string $code, bool $empty): self
    {
        $voucher = new self();
        if ($empty) {
            return $voucher;
        }

        $voucher->code = $code;

        return $voucher;
    }
}

final class BoardingPass
{
    private string $code;

    private function __construct()
    {
    }

    public static function of(string $code): self
    {
        $pass       = new self();
        $pass->code = $code;
        $pass       = new self();

        return $pass;
    }
}

abstract class Identifier
{
    protected string $id;

    protected function __construct()
    {
    }

    public static function fromString(string $id): static
    {
        $identifier     = new static();
        $identifier->id = $id;

        return $identifier;
    }
}

final class OrderIdentifier extends Identifier
{
    public function __construct()
    {
    }
}

final class Sku
{
    private string $code;

    private function __construct()
    {
    }

    public static function of(string $code): self
    {
        $sku       = new self();
        $sku->code = $code;

        return $sku;
    }

    public function blank(): self
    {
        return new self();
    }
}

final class Rate
{
    protected float $value;

    protected function __construct()
    {
    }

    public static function of(float $value): self
    {
        $rate        = new self();
        $rate->value = $value;

        return $rate;
    }

    public function withValue(float $value): self
    {
        $rate        = new self();
        $rate->value = $value;

        return $rate;
    }
}

final class Parcel
{
    use \Kibanly\CodingStandard\Tests\Fixtures\Traits\CreatesEmpty;

    private string $code;

    private function __construct()
    {
    }

    public static function of(string $code): self
    {
        $parcel       = new self();
        $parcel->code = $code;

        return $parcel;
    }
}

final class Email
{
    private string $value;

    private function __construct()
    {
    }

    public static function fromString(string $value): self
    {
        $email        = new self();
        $email->value = $value;

        return $email;
    }

    /**
     * @param list<string> $aliases
     */
    public function alias(array $aliases): string
    {
        foreach ($aliases as $alias) {
            if (\str_ends_with($this->value, $alias)) {
                return $alias;
            }
        }

        return $this->value;
    }

    /**
     * @param list<string> $items
     *
     * @return list<string>
     */
    public function sorted(array $items): array
    {
        \usort($items, static function (string $a, string $b): int {
            $order = $a <=> $b;

            return $order;
        });

        return $items;
    }
}

final class Phone
{
    private string $number;

    private function __construct()
    {
    }

    public static function of(string $number): self
    {
        $phone         = new self();
        $phone->number = $number;

        return $phone;
    }

    public function orBlank(bool $blank): self
    {
        if ($blank) {
            return new self();
        }

        return $this;
    }
}

final class Badge
{
    private string $label;

    private function __construct()
    {
    }

    public static function of(string $label): self
    {
        $badge        = new self();
        $badge->label = $label;

        return $badge;
    }

    /**
     * @return list<self>
     */
    public static function blanks(int $count): array
    {
        return \array_map(static fn (int $index): self => new self(), \range(1, $count));
    }
}

final class Tag
{
    private string $name;

    private function __construct()
    {
    }

    public static function of(string $name, bool $again): self
    {
        $tag       = new self();
        $tag->name = $name;
        if ($again) {
            $tag = new self();
        }

        return $tag;
    }
}

final class Level
{
    private int $value;

    private function __construct()
    {
    }

    public static function of(int $value): self
    {
        $level        = new self();
        $level->value = $value;

        return $level;
    }

    public function orEmpty(bool $empty): self
    {
        return $empty ? new self() : $this;
    }
}

final class Node
{
    private string $value;

    private ?self $child = null;

    private function __construct()
    {
    }

    public static function of(string $value): self
    {
        $node        = new self();
        $node->value = $value;
        $node->child = new self();

        return $node;
    }
}
