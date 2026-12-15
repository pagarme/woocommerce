<?php

namespace Woocommerce\Pagarme\Tests\Concrete;

use Brain;
use Mockery;
use PHPUnit\Framework\TestCase;
use Pagarme\Core\Payment\Aggregates\Customer;
use WC_Order;
use Woocommerce\Pagarme\Concrete\WoocommercePlatformOrderDecorator;
use Woocommerce\Pagarme\Model\Payment\InvalidPaymentAmountException;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class WoocommercePlatformOrderDecoratorAmountTest extends TestCase
{
    private const ORDER_TOTAL = 100.00;
    private const ORDER_TOTAL_IN_CENTS = 10000;

    /** @var array|null */
    private $capturedPayload;

    /** @var object[] */
    private $createdCardPayments = [];

    /** @var bool */
    private $useRealInstallments = false;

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

    public function testCreditCardShouldChargeTheOrderTotalWhenTheFormAmountIsTampered()
    {
        $decorator = $this->buildDecorator(
            [['payment_method' => 'credit_card']],
            ['payment_method' => 'credit_card', 'card_order_value' => '0,01']
        );

        $decorator->getPaymentMethodCollection();

        $this->assertSame(self::ORDER_TOTAL_IN_CENTS, (int) $this->capturedPayload['creditCard'][0]['amount']);
    }

    public function testCreditCardShouldChargeTheOrderTotalWhenTheFormAmountIsMissing()
    {
        $decorator = $this->buildDecorator(
            [['payment_method' => 'credit_card']],
            ['payment_method' => 'credit_card']
        );

        $decorator->getPaymentMethodCollection();

        $this->assertSame(self::ORDER_TOTAL_IN_CENTS, (int) $this->capturedPayload['creditCard'][0]['amount']);
    }

    public function testBilletShouldChargeTheOrderTotalWhenTheFormAmountIsTampered()
    {
        $decorator = $this->buildDecorator(
            [['payment_method' => 'boleto', 'boleto' => ['bank' => '237']]],
            ['payment_method' => 'billet', 'billet_value' => '0,01']
        );

        $decorator->getPaymentMethodCollection();

        $this->assertSame(self::ORDER_TOTAL_IN_CENTS, (int) $this->capturedPayload['boleto'][0]['amount']);
    }

    public function testVoucherShouldChargeTheOrderTotalWhenTheFormAmountIsTampered()
    {
        $decorator = $this->buildDecorator(
            [['payment_method' => 'voucher']],
            ['payment_method' => 'voucher', 'card_order_value' => '0,01', 'enable_multicustomers_voucher' => false]
        );

        $decorator->getPaymentMethodCollection();

        $this->assertSame(self::ORDER_TOTAL_IN_CENTS, (int) $this->capturedPayload['voucher'][0]['amount']);
    }

    public function testTwoCardsShouldKeepTheAmountsWhenTheyAddUpToTheOrderTotal()
    {
        $decorator = $this->buildDecorator($this->twoCreditCards(), $this->twoCardsFormData('60,00', '40,00'));

        $decorator->getPaymentMethodCollection();

        $this->assertSame(
            [6000, 4000],
            array_map('intval', array_column($this->capturedPayload['creditCard'], 'amount'))
        );
    }

    public function testTwoCardsShouldBeRejectedWhenTheyAddUpToLessThanTheOrderTotal()
    {
        $decorator = $this->buildDecorator($this->twoCreditCards(), $this->twoCardsFormData('0,01', '0,01'));

        $this->expectException(InvalidPaymentAmountException::class);

        $decorator->getPaymentMethodCollection();
    }

    public function testTwoCardsShouldBeRejectedWhenTheyAddUpToMoreThanTheOrderTotal()
    {
        $decorator = $this->buildDecorator($this->twoCreditCards(), $this->twoCardsFormData('90,00', '20,00'));

        $this->expectException(InvalidPaymentAmountException::class);

        $decorator->getPaymentMethodCollection();
    }

    public function testBilletAndCardShouldKeepTheAmountsWhenTheyAddUpToTheOrderTotal()
    {
        $decorator = $this->buildDecorator($this->billetAndCard(), $this->billetAndCardFormData('30,00', '70,00'));

        $decorator->getPaymentMethodCollection();

        $this->assertSame(7000, (int) $this->capturedPayload['creditCard'][0]['amount']);
        $this->assertSame(3000, (int) $this->capturedPayload['boleto'][0]['amount']);
    }

    public function testBilletAndCardShouldBeRejectedWhenTheyAddUpToLessThanTheOrderTotal()
    {
        $decorator = $this->buildDecorator($this->billetAndCard(), $this->billetAndCardFormData('0,01', '0,01'));

        $this->expectException(InvalidPaymentAmountException::class);

        $decorator->getPaymentMethodCollection();
    }

    public function testBilletAndCardShouldBeRejectedWhenTheyAddUpToMoreThanTheOrderTotal()
    {
        $decorator = $this->buildDecorator($this->billetAndCard(), $this->billetAndCardFormData('80,00', '80,00'));

        $this->expectException(InvalidPaymentAmountException::class);

        $decorator->getPaymentMethodCollection();
    }

    public function testCreditCardShouldApplyInterestOnceOverTheOrderTotalIgnoringTheFormAmount()
    {
        $this->useRealInstallments = true;
        $decorator = $this->buildDecorator(
            [['payment_method' => 'credit_card']],
            ['payment_method' => 'credit_card', 'card_order_value' => '0,01', 'installments' => 3]
        );

        $decorator->getPaymentMethodCollection();

        $this->assertSame(self::ORDER_TOTAL_IN_CENTS, (int) $this->capturedPayload['creditCard'][0]['amount']);
        $this->assertSame([10200], $this->chargedAmountsOfCards());
    }

    public function testTwoCardsShouldApplyEachCardsOwnInterestOverItsOwnAmount()
    {
        $this->useRealInstallments = true;
        $formData = $this->twoCardsFormData('60,00', '40,00');
        $formData['installments'] = 3;
        $formData['installments2'] = 1;
        $decorator = $this->buildDecorator($this->twoCreditCards(), $formData);

        $decorator->getPaymentMethodCollection();

        $this->assertSame(
            [6000, 4000],
            array_map('intval', array_column($this->capturedPayload['creditCard'], 'amount'))
        );
        $this->assertSame([6120, 4000], $this->chargedAmountsOfCards());
    }

    public function testBilletAndCardShouldApplyInterestOnlyToTheCardAmount()
    {
        $this->useRealInstallments = true;
        $formData = $this->billetAndCardFormData('30,00', '70,00');
        $formData['installments'] = 3;
        $decorator = $this->buildDecorator($this->billetAndCard(), $formData);

        $decorator->getPaymentMethodCollection();

        $this->assertSame(3000, (int) $this->capturedPayload['boleto'][0]['amount']);
        $this->assertSame([7140], $this->chargedAmountsOfCards());
    }

    /**
     * @return int[] the final amount each card payment was set to, in order
     */
    private function chargedAmountsOfCards()
    {
        return array_map(function ($payment) {
            return $payment->amounts[count($payment->amounts) - 1];
        }, $this->createdCardPayments);
    }

    private function twoCreditCards()
    {
        return [['payment_method' => 'credit_card'], ['payment_method' => 'credit_card']];
    }

    private function billetAndCard()
    {
        return [['payment_method' => 'boleto'], ['payment_method' => 'credit_card']];
    }

    private function twoCardsFormData($firstCard, $secondCard)
    {
        return [
            'payment_method' => '2_cards',
            'card_order_value' => $firstCard,
            'card_order_value2' => $secondCard,
            'brand' => 'visa',
            'brand2' => 'visa',
            'installments' => 1,
            'installments2' => 1,
            'pagarmetoken1' => 'token_1',
            'pagarmetoken2' => 'token_2',
            'enable_multicustomers_card1' => false,
            'enable_multicustomers_card2' => false,
        ];
    }

    private function billetAndCardFormData($billet, $card)
    {
        return [
            'payment_method' => 'billet_and_card',
            'billet_value' => $billet,
            'card_order_value' => $card,
            'brand' => 'visa',
            'installments' => 1,
            'pagarmetoken1' => 'token_1',
            'enable_multicustomers_card' => false,
        ];
    }

    private function mockInstallmentsWithoutInterest()
    {
        Mockery::mock('overload:Woocommerce\Pagarme\Model\CardInstallments')
            ->shouldReceive('getTotalWithInterest')
            ->andReturn(null);
    }

    private function configureRealInstallments()
    {
        Brain\Monkey\Functions\stubs([
            '__' => function ($text) {
                return $text;
            },
            'wc_price' => function ($price) {
                return (string) $price;
            },
            'get_option' => [
                'cc_installment_type' => 1,
                'cc_installments_maximum' => 12,
                'cc_installments_min_amount' => 0,
                'cc_installments_without_interest' => 1,
                'cc_installments_interest' => 2,
                'cc_installments_interest_increase' => 0,
            ],
        ]);
    }

    /**
     * Stands in for the core payment: like the core, it starts with the amount
     * from the payload and only ever has its amount replaced, never added to.
     */
    private function newCardPaymentRecorder($initialAmount)
    {
        return new class ($initialAmount) {
            public $amounts;

            public function __construct($initialAmount)
            {
                $this->amounts = [(int) $initialAmount];
            }

            public function setAmount($amount)
            {
                $this->amounts[] = $amount;
            }
        };
    }

    private function buildDecorator(array $paymentInformation, array $formData)
    {
        Mockery::mock('overload:Pagarme\Core\Kernel\Services\LocalizationService');
        Mockery::mock('overload:Pagarme\Core\Kernel\Services\OrderService');
        Mockery::mock('overload:Pagarme\Core\Kernel\Services\OrderLogService');

        $payment = Mockery::mock('overload:Woocommerce\Pagarme\Model\Payment');
        $payment->shouldReceive('get_payment_data')->andReturn($paymentInformation);

        $this->useRealInstallments ? $this->configureRealInstallments() : $this->mockInstallmentsWithoutInterest();

        $paymentFactory = Mockery::mock('overload:Pagarme\Core\Payment\Factories\PaymentFactory');
        $paymentFactory->shouldReceive('createFromJson')
            ->andReturnUsing(function ($json) {
                $this->capturedPayload = json_decode($json, true);
                $this->createdCardPayments = [];
                foreach ($this->capturedPayload['creditCard'] ?? [] as $card) {
                    $this->createdCardPayments[] = $this->newCardPaymentRecorder($card['amount']);
                }
                return $this->createdCardPayments;
            });

        $customerId = Mockery::mock(\Pagarme\Core\Kernel\ValueObjects\Id\CustomerId::class);
        $customerId->shouldReceive('getValue')->andReturn('cus_test');
        $customer = Mockery::mock(new Customer());
        $customer->shouldReceive('getPagarmeId')->andReturn($customerId);

        $order = Mockery::mock(WC_Order::class);
        $order->shouldReceive('get_total')->andReturn(self::ORDER_TOTAL);
        $order->shouldReceive('get_total_tax')->andReturn(0);

        $formData = array_merge(
            ['brand' => 'visa', 'installments' => 1, 'pagarmetoken1' => 'token_1', 'card_id' => null],
            $formData
        );

        $decorator = new WoocommercePlatformOrderDecorator($formData, $formData['payment_method']);
        $decorator->setCustomer($customer);
        $decorator->setPlatformOrder($order);

        return $decorator;
    }
}
