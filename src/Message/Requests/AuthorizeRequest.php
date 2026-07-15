<?php

namespace Omnipay\Stripe\Message\Requests;

use Stripe\StripeObject;

class AuthorizeRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $params = $this->paymentIntentParams('manual');

        return $this->getStripeClient()->paymentIntents->create($params, [
            'expand' => ['latest_charge'],
        ]);
    }
}
