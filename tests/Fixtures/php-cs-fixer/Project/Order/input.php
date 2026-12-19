<?php
namespace App\Domain;
use App\Domain\Exception\OrderAlreadyPaid;
use \App\Domain\Customer;
use App\Domain\Line;

/**
 * An order of a customer.
 *
 * @author Someone <someone@example.com>
 */
class Order
{
    /** @return int */
    public function total()
    {
        $total = 0;
        foreach ($this->lines as $line) $total = $total + $line->price();
        return $total;
    }
    /** @var string|null */
    private $note;
    private $lines = array();
    const STATUS_PENDING = "pending";
    const STATUS_PAID = "paid";
    private ?\DateTime $paidAt = null;
    public function __construct(private int $id, private Customer $customer, private string $status = self::STATUS_PENDING) {}

    /**
     * @param Line $line
     * @return void
     */
    public function addLine(Line $line)
    {
        if (in_array($line, $this->lines)) {
            throw new \DomainException("The line ".$line->id()." is already in the order");
        }
        $this->lines[] = $line;
    }

    public function pay()
    {
        if ($this->status != self::STATUS_PENDING) {
            throw new OrderAlreadyPaid($this->id);
        } else {
            $this->paidAt = new \DateTime();
            $this->status = self::STATUS_PAID;
        }
    }

    /**
     * @param string|null $note
     * @return void
     */
    public function annotate($note)
    {
        $this->note = $note;
    }

    public function isPaid(): bool
    {
        return !is_null($this->paidAt);
    }

    public static function create($id, Customer $customer): static
    {
        return new static($id, $customer);
    }
}
