<?php

namespace Omnipay\Stripe\Message\Requests;

use Omnipay\Common\Exception\InvalidRequestException;
use Stripe\StripeObject;

class CaptureRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $this->validate('transactionReference');

        $reference = (string) $this->getTransactionReference();
        $paymentIntentId = $this->resolvePaymentIntentId($reference);

        if ($paymentIntentId !== null) {
            $params = [];
            if ($this->getAmountInteger()) {
                $params['amount_to_capture'] = $this->getAmountInteger();
            }
            $params['expand'] = ['latest_charge'];

            return $this->getStripeClient()->paymentIntents->capture(
                $paymentIntentId,
                $params,
                $this->requestOptions()
            );
        }

        if (!str_starts_with($reference, 'ch_')) {
            throw new InvalidRequestException("Unsupported Stripe transaction reference: {$reference}");
        }

        $params = [];
        if ($this->getAmountInteger()) {
            $params['amount'] = $this->getAmountInteger();
        }

        return $this->getStripeClient()->charges->capture($reference, $params, $this->requestOptions());
    }
}
