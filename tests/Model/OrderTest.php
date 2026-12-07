<?php

namespace Woocommerce\Pagarme\Tests\Model;

use Brain;
use Mockery;
use PHPUnit\Framework\TestCase;
use Woocommerce\Pagarme\Model\Order;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class OrderTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Brain\Monkey\setUp();
    }

    public function tearDown(): void
    {
        Mockery::close();
        Brain\Monkey\tearDown();
        parent::tearDown();
    }

    public function testGetTotalAmountByChargesShouldSumChargesFetchingThemOnlyOnce()
    {
        $order = Mockery::mock(Order::class)->makePartial();
        $order->shouldReceive('get_charges')
            ->once()
            ->andReturn([$this->chargeWithAmount(1500), $this->chargeWithAmount(2550)]);

        $this->assertSame(40.5, $order->getTotalAmountByCharges());
    }

    public function testGetTotalAmountByChargesShouldReturnFalseWhenThereAreNoCharges()
    {
        $order = Mockery::mock(Order::class)->makePartial();
        $order->shouldReceive('get_charges')->once()->andReturn(false);

        $this->assertFalse($order->getTotalAmountByCharges());
    }

    private function chargeWithAmount(int $amountInCents)
    {
        $charge = Mockery::mock();
        $charge->shouldReceive('getAmount')->andReturn($amountInCents);

        return $charge;
    }
}
