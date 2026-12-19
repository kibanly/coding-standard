<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Exception\OrderAlreadyPaid;

/**
 * An order of a customer.
 */
class Order
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID    = 'paid';

    /** @var string|null */
    private $note;

    private $lines             = [];
    private ?\DateTime $paidAt = null;

    public function __construct(
        private int $id,
        private Customer $customer,
        private string $status = self::STATUS_PENDING
    ) {}

    /**
     * @return int
     */
    public function total()
    {
        $total = 0;
        foreach ($this->lines as $line) {
            $total += $line->price();
        }

        return $total;
    }

    public function addLine(Line $line): void
    {
        if (\in_array($line, $this->lines)) {
            throw new \DomainException('The line ' . $line->id() . ' is already in the order');
        }
        $this->lines[] = $line;
    }

    public function pay(): void
    {
        if (self::STATUS_PENDING != $this->status) {
            throw new OrderAlreadyPaid($this->id);
        }
        $this->paidAt = new \DateTime();
        $this->status = self::STATUS_PAID;
    }

    /**
     * @param string|null $note
     */
    public function annotate($note): void
    {
        $this->note = $note;
    }

    public function isPaid(): bool
    {
        return null !== $this->paidAt;
    }

    public static function create($id, Customer $customer): static
    {
        return new static($id, $customer);
    }
}
