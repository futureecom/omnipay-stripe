<?php

namespace Omnipay\Stripe\Message\Requests;

use Stripe\StripeObject;

class AuthorizeRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $params = $this->paymentIntentParams('manual');

        $params['expand'] = ['latest_charge'];

        return $this->getStripeClient()->paymentIntents->create($params, $this->requestOptions());
    }
}
