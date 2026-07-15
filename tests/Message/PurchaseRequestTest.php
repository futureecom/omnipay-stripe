<?php

namespace Tests\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Stripe\Message\Requests\AuthorizeRequest;
use Omnipay\Stripe\Message\Requests\PurchaseRequest;
use Omnipay\Stripe\Message\Responses\Response;
use Omnipay\Tests\TestCase;

class PurchaseRequestTest extends TestCase
{
    protected PurchaseRequest $request;

    protected function setUp(): void
    {
        parent::setUp();

        $this->request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $this->request->initialize([
            'apiKey' => 'sk_test_example',
            'testMode' => true,
        ]);
    }

    public function test_build_payment_intent_params_with_token(): void
    {
        $this->request->setAmount('50.00');
        $this->request->setCurrency('USD');
        $this->request->setToken('tok_123');

        $method = new \ReflectionMethod(PurchaseRequest::class, 'buildPaymentIntentParams');
        $method->setAccessible(true);
        $params = $method->invoke($this->request, 'automatic');

        $this->assertSame(5000, $params['amount']);
        $this->assertSame('usd', $params['currency']);
        $this->assertSame('automatic', $params['capture_method']);
        $this->assertTrue($params['confirm']);
        $this->assertSame('card', $params['payment_method_data']['type']);
        $this->assertSame('tok_123', $params['payment_method_data']['card']['token']);
    }

    public function test_build_payment_intent_params_with_payment_method(): void
    {
        $this->request->setAmount('50.00');
        $this->request->setCurrency('USD');
        $this->request->setStripePaymentMethod('pm_123');

        $method = new \ReflectionMethod(PurchaseRequest::class, 'buildPaymentIntentParams');
        $method->setAccessible(true);
        $params = $method->invoke($this->request, 'automatic');

        $this->assertSame('pm_123', $params['payment_method']);
        $this->assertArrayNotHasKey('payment_method_data', $params);
    }

    public function test_missing_source_throws(): void
    {
        $this->request->setAmount('50.00');
        $this->request->setCurrency('USD');

        $this->expectException(InvalidRequestException::class);
        $this->expectExceptionMessage('The source parameter is required');

        $method = new \ReflectionMethod(AuthorizeRequest::class, 'buildPaymentIntentParams');
        $method->setAccessible(true);
        $method->invoke($this->request, 'manual');
    }
}

class ResponseTest extends TestCase
{
    public function test_payment_intent_transaction_reference_prefers_latest_charge(): void
    {
        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $response = new Response($request, [
            'object' => 'payment_intent',
            'id' => 'pi_123',
            'latest_charge' => 'ch_456',
            'status' => 'succeeded',
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('ch_456', $response->getTransactionReference());
    }

    public function test_error_response(): void
    {
        $request = new PurchaseRequest($this->getHttpClient(), $this->getHttpRequest());
        $response = new Response($request, [
            'error' => [
                'code' => 'token_already_used',
                'message' => 'You cannot use a Stripe token more than once: tok_123.',
            ],
        ]);

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('token_already_used', $response->getCode());
        $this->assertSame('You cannot use a Stripe token more than once: tok_123.', $response->getMessage());
    }
}
