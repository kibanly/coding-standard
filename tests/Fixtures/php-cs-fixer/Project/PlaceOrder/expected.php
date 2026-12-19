<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\Order;
use App\Domain\OrderRepository;
use Psr\Log\LoggerInterface;

final class PlaceOrder
{
    public const MAX_LINES = 1000;

    public function __construct(
        private OrderRepository $orders,
        private LoggerInterface $logger
    ) {}

    public function __invoke(int $customerId, array $lines): Order
    {
        if (0 == \count($lines) || \count($lines) > self::MAX_LINES) {
            throw new \InvalidArgumentException(\sprintf('An order has between 1 and %d lines', self::MAX_LINES));
        }

        $prices = \array_map(static fn ($line) => $line['price'], $lines);
        $order  = $this->orders->create($customerId, \array_sum($prices));
        $this->logger->info("Order of {$customerId} placed", ['total' => \array_sum($prices), 'lines' => \count($lines)]);
        $this->orders
            ->save($order);

        return $order;
    }

    /**
     * @return array<Order>
     */
    public function pending(): array
    {
        $pending = \array_filter($this->orders->all(), static fn ($order) => false == $order->isPaid());

        return $pending;
    }

    private function amountInCents(float $amount): int
    {
        return (int) \round($amount * 100);
    }

    private function placedAt(): string
    {
        return new \DateTime()->format(\DATE_ATOM);
    }
}
