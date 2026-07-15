<?php

namespace Omnipay\Stripe\Message;

use Stripe\PaymentIntent;

final class PaymentIntentHelper
{
    public static function chargeIdFromPaymentIntent(PaymentIntent $paymentIntent): ?string
    {
        $latestCharge = $paymentIntent->latest_charge;

        if (is_string($latestCharge) && $latestCharge !== '') {
            return $latestCharge;
        }

        if (is_object($latestCharge) && isset($latestCharge->id)) {
            return $latestCharge->id;
        }

        return null;
    }

    public static function isSuccessful(PaymentIntent $paymentIntent): bool
    {
        return in_array($paymentIntent->status, ['succeeded', 'requires_capture'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public static function paymentIntentToArray(PaymentIntent $paymentIntent): array
    {
        return json_decode(json_encode($paymentIntent, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
