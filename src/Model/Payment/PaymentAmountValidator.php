<?php

namespace Woocommerce\Pagarme\Model\Payment;

/**
 * The browser is never a source of truth for how much is charged: a single
 * payment always charges the order total, and split payments must add up to it.
 * Amounts are in cents and exclude installment interest.
 */
class PaymentAmountValidator
{
    /** @var int */
    private $orderTotalInCents;

    /**
     * @param int $orderTotalInCents
     */
    public function __construct($orderTotalInCents)
    {
        $this->orderTotalInCents = (int) $orderTotalInCents;
    }

    /**
     * @return int
     */
    public function getOrderTotalInCents()
    {
        return $this->orderTotalInCents;
    }

    /**
     * @param int[] $partsInCents
     *
     * @throws InvalidPaymentAmountException
     */
    public function assertPartsSumToOrderTotal(array $partsInCents)
    {
        $received = array_sum($partsInCents);

        if (
            empty($partsInCents)
            || min($partsInCents) < 0
            || $received !== $this->orderTotalInCents
        ) {
            throw new InvalidPaymentAmountException(sprintf(
                'Payment parts do not match the order total (expected %d, received %d).',
                $this->orderTotalInCents,
                $received
            ));
        }
    }
}
