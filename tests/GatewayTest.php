<?php

namespace Tests;

use Omnipay\Stripe\Gateway;
use Omnipay\Stripe\Message\Requests\AuthorizeRequest;
use Omnipay\Stripe\Message\Requests\CaptureRequest;
use Omnipay\Stripe\Message\Requests\CompleteAuthorizeRequest;
use Omnipay\Stripe\Message\Requests\CompletePurchaseRequest;
use Omnipay\Stripe\Message\Requests\CreateCardRequest;
use Omnipay\Stripe\Message\Requests\PurchaseRequest;
use Omnipay\Stripe\Message\Requests\RefundRequest;
use Omnipay\Stripe\Message\Requests\VoidRequest;
use Omnipay\Tests\GatewayTestCase;

class GatewayTest extends GatewayTestCase
{
    /** @var Gateway */
    protected $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new Gateway($this->getHttpClient(), $this->getHttpRequest());
        $this->gateway->setApiKey('sk_test_example');
        $this->gateway->setPublishableKey('pk_test_example');
    }

    public function test_gateway_name(): void
    {
        $this->assertSame('Stripe Payment Intents', $this->gateway->getName());
    }

    public function test_default_parameters(): void
    {
        $defaults = $this->gateway->getDefaultParameters();
        $this->assertArrayHasKey('apiKey', $defaults);
        $this->assertArrayHasKey('publishableKey', $defaults);
        $this->assertArrayHasKey('stripeVersion', $defaults);
    }

    public function test_authorize(): void
    {
        $request = $this->gateway->authorize([
            'amount' => '100.00',
            'currency' => 'USD',
            'source' => 'tok_123',
        ]);

        $this->assertInstanceOf(AuthorizeRequest::class, $request);
        $this->assertSame('100.00', $request->getAmount());
        $this->assertSame('USD', $request->getCurrency());
        $this->assertSame('tok_123', $request->getSource());
    }

    public function test_purchase(): void
    {
        $request = $this->gateway->purchase([
            'amount' => '50.00',
            'currency' => 'USD',
            'token' => 'tok_456',
        ]);

        $this->assertInstanceOf(PurchaseRequest::class, $request);
        $this->assertSame('50.00', $request->getAmount());
        $this->assertSame('tok_456', $request->getToken());
    }

    public function test_capture(): void
    {
        $request = $this->gateway->capture([
            'transactionReference' => 'pi_123',
            'amount' => '100.00',
            'currency' => 'USD',
        ]);

        $this->assertInstanceOf(CaptureRequest::class, $request);
        $this->assertSame('pi_123', $request->getTransactionReference());
    }

    public function test_complete_authorize(): void
    {
        $request = $this->gateway->completeAuthorize([
            'transactionReference' => 'pi_123',
        ]);

        $this->assertInstanceOf(CompleteAuthorizeRequest::class, $request);
        $this->assertSame('pi_123', $request->getTransactionReference());
    }

    public function test_complete_purchase(): void
    {
        $request = $this->gateway->completePurchase([
            'amount' => '100.00',
            'currency' => 'USD',
            'source' => 'tok_789',
        ]);

        $this->assertInstanceOf(CompletePurchaseRequest::class, $request);
        $this->assertSame('tok_789', $request->getSource());
    }

    public function test_refund(): void
    {
        $request = $this->gateway->refund([
            'transactionReference' => 'ch_123',
            'amount' => '10.00',
            'currency' => 'USD',
        ]);

        $this->assertInstanceOf(RefundRequest::class, $request);
        $this->assertSame('ch_123', $request->getTransactionReference());
    }

    public function test_void(): void
    {
        $request = $this->gateway->void([
            'transactionReference' => 'pi_123',
        ]);

        $this->assertInstanceOf(VoidRequest::class, $request);
        $this->assertSame('pi_123', $request->getTransactionReference());
    }

    public function test_create_card(): void
    {
        $request = $this->gateway->createCard([
            'token' => 'tok_card',
        ]);

        $this->assertInstanceOf(CreateCardRequest::class, $request);
        $this->assertSame('tok_card', $request->getToken());
    }
}
