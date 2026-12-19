<?php
namespace App\Tests\Domain;

use PHPUnit\Framework\TestCase;
use App\Domain\Order;

class OrderTest extends TestCase
{
    /**
     * @dataProvider totals
     */
    public function testItAddsTheLines(array $prices, int $total)
    {
        $order = new Order(1, $this->createMock(\App\Domain\Customer::class));
        foreach ($prices as $price) {
            $order->addLine(new \App\Domain\Line($price));
        }
        $this->assertEquals($total, $order->total());
        static::assertTrue($order->total() == $total);
        $this->assertTrue(is_int($order->total()));
    }

    public function testItCannotBePaidTwice()
    {
        $this->setExpectedException(\App\Domain\Exception\OrderAlreadyPaid::class, 'The order 1 is already paid');
        $customer = $this->createMock(\App\Domain\Customer::class);
        $customer->expects(static::never())->method('id');
        $order = Order::create(1, $customer);
        $order->pay();
        $order->pay();
    }

    public function testItIsExportedToTheBilling()
    {
        if (!extension_loaded('intl')) {
            $this->markTestSkipped('The billing needs intl');
            return;
        }
        $this->assertSame('1', Order::create(1, $this->createMock(\App\Domain\Customer::class))->billingId());
    }

    /**
     * @expectedException \RuntimeException
     */
    public function testItCannotBePaidWithoutCustomer()
    {
        $this->assertFileNotExists('/tmp/orders.lock');
        $this->assertInstanceOf(\PHPUnit_Framework_TestCase::class, $this);
        Order::create(1, $this->getMock(\App\Domain\Customer::class))->pay();
    }

    public function totals()
    {
        return [
            'no lines' => [[], 0],
            'two lines' => [[10, 20], 30]
        ];
    }

    public function setUp(): void
    {
    }
}
