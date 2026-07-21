<?php

namespace Omnipay\Stripe\Message\Requests;

use Omnipay\Stripe\Message\PaymentIntentHelper;
use Stripe\PaymentIntent;
use Stripe\StripeObject;

class VoidRequest extends AbstractRequest
{
    protected function sendStripeRequest(): StripeObject
    {
        $this->validate('transactionReference');

        $reference = (string) $this->getTransactionReference();
        $paymentIntentId = $this->resolvePaymentIntentId($reference);

        if ($paymentIntentId !== null) {
            $paymentIntent = $this->getStripeClient()->paymentIntents->retrieve($paymentIntentId);

            if ($paymentIntent->status === 'requires_capture') {
                return $this->getStripeClient()->paymentIntents->cancel(
                    $paymentIntentId,
                    ['expand' => ['latest_charge']],
                    $this->requestOptions()
                );
            }

            if ($paymentIntent->status === 'succeeded') {
                return $this->refundCapturedPaymentIntent($paymentIntent);
            }

            return $paymentIntent;
        }

        return $this->getStripeClient()->refunds->create([
            'charge' => $this->resolveChargeId($reference),
        ], $this->requestOptions());
    }

    private function refundCapturedPaymentIntent(PaymentIntent $paymentIntent): StripeObject
    {
        $chargeId = PaymentIntentHelper::chargeIdFromPaymentIntent($paymentIntent);
        if ($chargeId === null) {
            $paymentIntent = $this->getStripeClient()->paymentIntents->retrieve($paymentIntent->id, [
                'expand' => ['latest_charge'],
            ]);
            $chargeId = PaymentIntentHelper::chargeIdFromPaymentIntent($paymentIntent);
        }

        return $this->getStripeClient()->refunds->create([
            'charge' => $chargeId,
        ], $this->requestOptions());
    }
}
