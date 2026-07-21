<?php

namespace Omnipay\Stripe\Message\Requests;

use Omnipay\Common\Exception\InvalidRequestException;
use Stripe\StripeObject;

class CompleteAuthorizeRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $this->validate('transactionReference');

        $reference = (string) $this->getTransactionReference();
        $paymentIntentId = $this->resolvePaymentIntentId($reference);

        if ($paymentIntentId === null) {
            throw new InvalidRequestException("Unsupported Stripe transaction reference: {$reference}");
        }

        return $this->getStripeClient()->paymentIntents->retrieve(
            $paymentIntentId,
            ['expand' => ['latest_charge']],
            $this->requestOptions()
        );
    }
}
