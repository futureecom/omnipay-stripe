<?php

namespace Omnipay\Stripe\Message\Requests;

use Stripe\StripeObject;

class RefundRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $this->validate('transactionReference', 'amount');

        $chargeId = $this->resolveChargeId((string) $this->getTransactionReference());

        return $this->getStripeClient()->refunds->create([
            'charge' => $chargeId,
            'amount' => $this->getAmountInteger(),
        ], $this->requestOptions());
    }
}
