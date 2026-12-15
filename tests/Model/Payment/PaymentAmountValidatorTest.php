<?php

namespace Woocommerce\Pagarme\Tests\Model\Payment;

use PHPUnit\Framework\TestCase;
use Woocommerce\Pagarme\Model\Payment\InvalidPaymentAmountException;
use Woocommerce\Pagarme\Model\Payment\PaymentAmountValidator;

class PaymentAmountValidatorTest extends TestCase
{
    public function testSinglePaymentAmountShouldBeTheOrderTotalInCents()
    {
        $validator = new PaymentAmountValidator(10050);

        $this->assertSame(10050, $validator->getOrderTotalInCents());
    }

    public function testPartsThatSumToTheOrderTotalShouldBeAccepted()
    {
        $validator = new PaymentAmountValidator(10000);

        $validator->assertPartsSumToOrderTotal([6000, 4000]);

        $this->addToAssertionCount(1);
    }

    public function testPartsThatSumToLessThanTheOrderTotalShouldBeRejected()
    {
        $validator = new PaymentAmountValidator(10000);

        $this->expectException(InvalidPaymentAmountException::class);

        $validator->assertPartsSumToOrderTotal([1, 1]);
    }

    public function testPartsThatSumToMoreThanTheOrderTotalShouldBeRejected()
    {
        $validator = new PaymentAmountValidator(10000);

        $this->expectException(InvalidPaymentAmountException::class);

        $validator->assertPartsSumToOrderTotal([9000, 2000]);
    }

    public function testNoPartsShouldBeRejected()
    {
        $validator = new PaymentAmountValidator(10000);

        $this->expectException(InvalidPaymentAmountException::class);

        $validator->assertPartsSumToOrderTotal([]);
    }

    public function testNegativePartShouldBeRejectedEvenWhenTheSumMatches()
    {
        $validator = new PaymentAmountValidator(10000);

        $this->expectException(InvalidPaymentAmountException::class);

        $validator->assertPartsSumToOrderTotal([-5000, 15000]);
    }

    public function testRejectionMessageShouldNotExposeCardData()
    {
        $validator = new PaymentAmountValidator(10000);

        try {
            $validator->assertPartsSumToOrderTotal([1, 1]);
            $this->fail('Expected InvalidPaymentAmountException');
        } catch (InvalidPaymentAmountException $exception) {
            $this->assertSame(
                'Payment parts do not match the order total (expected 10000, received 2).',
                $exception->getMessage()
            );
        }
    }
}
