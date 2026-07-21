<?php

namespace Omnipay\Stripe\Message\Requests;

use Omnipay\Common\Exception\InvalidRequestException;
use Stripe\StripeObject;

/**
 * Completes a purchase using a legacy token stored as the transaction reference.
 */
class CompletePurchaseRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $reference = (string) ($this->getTransactionReference() ?: $this->getSource());
        if ($reference === '') {
            throw new InvalidRequestException('The transactionReference parameter is required');
        }

        if (str_starts_with($reference, 'tok_')) {
            $this->setToken($reference);
        } elseif (str_starts_with($reference, 'pm_')) {
            $this->setPaymentMethod($reference);
        } else {
            $this->setSource($reference);
        }

        $params = $this->paymentIntentParams('automatic');

        $params['expand'] = ['latest_charge'];

        return $this->getStripeClient()->paymentIntents->create($params, $this->requestOptions());
    }
}
