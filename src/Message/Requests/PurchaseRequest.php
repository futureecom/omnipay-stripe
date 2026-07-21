<?php

namespace Omnipay\Stripe\Message\Requests;

class PurchaseRequest extends AuthorizeRequest
{
    protected function sendStripeRequest(): \Stripe\StripeObject
    {
        $params = $this->paymentIntentParams('automatic');

        $params['expand'] = ['latest_charge'];

        return $this->getStripeClient()->paymentIntents->create($params, $this->requestOptions());
    }
}
