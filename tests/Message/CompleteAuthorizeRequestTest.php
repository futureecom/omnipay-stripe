<?php

namespace Tests\Message;

use Omnipay\Common\Http\Client;
use Omnipay\Stripe\Message\Requests\CompleteAuthorizeRequest;
use PHPUnit\Framework\TestCase;
use Stripe\Service\PaymentIntentService;
use Stripe\StripeClient;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

class CompleteAuthorizeRequestTest extends TestCase
{
    public function test_it_retrieves_the_existing_payment_intent(): void
    {
        $paymentIntents = $this->createMock(PaymentIntentService::class);
        $paymentIntents->expects($this->once())
            ->method('retrieve')
            ->with('pi_auth', ['expand' => ['latest_charge']], [])
            ->willReturn(\Stripe\PaymentIntent::constructFrom([
                'object' => 'payment_intent',
                'id' => 'pi_auth',
                'status' => 'requires_capture',
                'latest_charge' => 'ch_auth',
            ]));

        $client = $this->createMock(StripeClient::class);
        $client->paymentIntents = $paymentIntents;

        $request = new CompleteAuthorizeRequest(new Client(), new HttpRequest());
        $request->initialize([
            'apiKey' => 'sk_test_example',
            'transactionReference' => 'pi_auth',
        ]);
        $request->setStripeClient($client);

        $response = $request->send();

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('pi_auth', $response->getPaymentIntentReference());
    }
}
