<?php

namespace Tests\Message;

use Omnipay\Common\Http\Client;
use Omnipay\Stripe\Message\PaymentIntentHelper;
use Omnipay\Stripe\Message\Requests\PurchaseRequest;
use Omnipay\Stripe\Message\Responses\Response;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

class ResponseTest extends TestCase
{
    public function test_it_returns_charge_id_for_successful_payment_intent(): void
    {
        $paymentIntent = \Stripe\PaymentIntent::constructFrom([
            'object' => 'payment_intent',
            'id' => 'pi_123',
            'status' => 'succeeded',
            'latest_charge' => 'ch_123',
        ]);

        $response = new Response($this->makeRequest(), $paymentIntent);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('ch_123', $response->getTransactionReference());
    }

    public function test_it_maps_stripe_errors(): void
    {
        $response = new Response($this->makeRequest(), [
            'error' => [
                'code' => 'resource_missing',
                'message' => 'No such charge: wasd',
            ],
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('resource_missing', $response->getCode());
        $this->assertSame('No such charge: wasd', $response->getMessage());
    }

    public function test_it_treats_requires_capture_as_successful_authorization(): void
    {
        $paymentIntent = \Stripe\PaymentIntent::constructFrom([
            'object' => 'payment_intent',
            'id' => 'pi_auth',
            'status' => 'requires_capture',
            'latest_charge' => 'ch_auth',
        ]);

        $response = new Response($this->makeRequest(), $paymentIntent);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('ch_auth', PaymentIntentHelper::chargeIdFromPaymentIntent($paymentIntent));
    }

    public function test_it_exposes_only_explicit_payment_intent_action_fields(): void
    {
        $response = new Response($this->makeRequest(), [
            'object' => 'payment_intent',
            'id' => 'pi_action',
            'status' => 'requires_action',
            'client_secret' => 'pi_action_secret_value',
            'next_action' => ['type' => 'use_stripe_sdk'],
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertTrue($response->isRedirect());
        $this->assertSame('pi_action', $response->getPaymentIntentReference());
        $this->assertSame('pi_action_secret_value', $response->getClientSecret());
        $this->assertSame('requires_action', $response->getStripeStatus());
        $this->assertSame('use_stripe_sdk', $response->getNextActionType());
    }

    public function test_it_does_not_treat_a_canceled_intent_as_successful(): void
    {
        $response = new Response($this->makeRequest(), [
            'object' => 'payment_intent',
            'id' => 'pi_canceled',
            'status' => 'canceled',
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertFalse($response->isRedirect());
    }

    private function makeRequest(): PurchaseRequest
    {
        return new PurchaseRequest(new Client(), new HttpRequest());
    }
}
