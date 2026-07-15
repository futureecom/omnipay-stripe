<?php

namespace Omnipay\Stripe\Message\Requests;

use Omnipay\Common\Exception\InvalidRequestException;
use Stripe\StripeObject;

class CreateCardRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $paymentMethodId = $this->resolvePaymentMethodId();
        if ($paymentMethodId === null) {
            throw new InvalidRequestException('The source parameter is required');
        }

        $client = $this->getStripeClient();

        if ($this->getCustomerReference()) {
            $client->paymentMethods->attach($paymentMethodId, [
                'customer' => $this->getCustomerReference(),
            ]);

            $customer = $client->customers->update($this->getCustomerReference(), [
                'invoice_settings' => [
                    'default_payment_method' => $paymentMethodId,
                ],
            ]);

            return $this->legacyCustomerResponse($customer, $paymentMethodId);
        }

        $customer = $client->customers->create([
            'description' => $this->getDescription(),
            'payment_method' => $paymentMethodId,
            'invoice_settings' => [
                'default_payment_method' => $paymentMethodId,
            ],
        ]);

        return $this->legacyCustomerResponse($customer, $paymentMethodId);
    }

    private function legacyCustomerResponse(StripeObject $customer, string $paymentMethodId): StripeObject
    {
        $paymentMethod = $this->getStripeClient()->paymentMethods->retrieve($paymentMethodId);
        $card = $paymentMethod->card ?? null;

        $legacyCard = [
            'id' => $paymentMethod->id,
            'object' => 'card',
            'brand' => $card->brand ?? null,
            'last4' => $card->last4 ?? null,
            'exp_month' => $card->exp_month ?? null,
            'exp_year' => $card->exp_year ?? null,
            'customer' => $customer->id,
        ];

        $payload = json_decode(json_encode($customer, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        $payload['object'] = 'customer';
        $payload['default_source'] = $paymentMethod->id;
        $payload['sources'] = [
            'object' => 'list',
            'data' => [$legacyCard],
        ];

        return StripeObject::constructFrom($payload);
    }
}
