<?php

declare(strict_types=1);

namespace App\Tests\Domain;

use App\Domain\Customer;
use App\Domain\Exception\OrderAlreadyPaid;
use App\Domain\Line;
use App\Domain\Order;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class OrderTest extends TestCase
{
    protected function setUp(): void {}

    #[DataProvider('provide_itAddsTheLines_cases')]
    #[Test]
    public function it_adds_the_lines(array $prices, int $total): void
    {
        $order = new Order(1, $this->createMock(Customer::class));
        foreach ($prices as $price) {
            $order->addLine(new Line($price));
        }
        self::assertSame($total, $order->total());
        self::assertTrue($order->total() == $total);
        self::assertIsInt($order->total());
    }

    public static function provide_itAddsTheLines_cases(): iterable
    {
        return [
            'no lines'  => [[], 0],
            'two lines' => [[10, 20], 30]
        ];
    }

    #[Test]
    public function it_cannot_be_paid_twice(): void
    {
        $this->expectException(OrderAlreadyPaid::class);
        $this->expectExceptionMessage('The order 1 is already paid');
        $customer = $this->createMock(Customer::class);
        $customer->expects($this->never())->method('id');
        $order = Order::create(1, $customer);
        $order->pay();
        $order->pay();
    }

    #[Test]
    public function it_is_exported_to_the_billing(): void
    {
        if (!\extension_loaded('intl')) {
            self::markTestSkipped('The billing needs intl');

            return;
        }
        self::assertSame('1', Order::create(1, $this->createMock(Customer::class))->billingId());
    }

    #[Test]
    public function it_cannot_be_paid_without_customer(): void
    {
        $this->expectException(\RuntimeException::class);

        self::assertFileDoesNotExist('/tmp/orders.lock');
        self::assertInstanceOf(\PHPUnit\Framework\TestCase::class, $this);
        Order::create(1, $this->createMock(Customer::class))->pay();
    }
}
