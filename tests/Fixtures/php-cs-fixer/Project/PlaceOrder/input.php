<?php

namespace App\Application;

use Psr\Log\LoggerInterface;
use App\Domain\OrderRepository;
use App\Domain\Order;

final class PlaceOrder
{
    const MAX_LINES = 1000;

    public function __construct(private OrderRepository $orders, private LoggerInterface $logger)
    {
    }

    public function __invoke(int $customerId, array $lines): Order
    {
        if (count($lines) == 0 || count($lines) > self::MAX_LINES) {
            throw new \InvalidArgumentException(sprintf("An order has between 1 and %d lines", self::MAX_LINES));
        }

        $prices = array_map(function ($line) { return $line['price']; }, $lines);
        $order = $this->orders->create($customerId, array_sum($prices));
        $this->logger->info("Order of $customerId placed", ['total' => array_sum($prices), 'lines' => count($lines)]);
        $this->orders
        ->save($order);
        return $order;
    }

    /**
     * @return Order[]
     */
    public function pending(): array
    {
        $pending = array_filter($this->orders->all(), fn ($order) => $order->isPaid() == false);
        return $pending;
    }

    private function amountInCents(float $amount): int
    {
        return intval(round($amount * 100));
    }

    private function placedAt(): string
    {
        return (new \DateTime())->format(DATE_ATOM);
    }
}
