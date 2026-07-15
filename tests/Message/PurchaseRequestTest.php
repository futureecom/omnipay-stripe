<?php

namespace Tests\Message;

use Money\Currency;
use Money\Money;
use Omnipay\Common\Http\Client;
use Omnipay\Stripe\Message\Requests\PurchaseRequest;
use PHPUnit\Framework\TestCase;
use Stripe\Service\PaymentIntentService;
use Stripe\StripeClient;
use Symfony\Component\HttpFoundation\Request as HttpRequest;

class PurchaseRequestTest extends TestCase
{
    public function test_it_creates_a_confirmed_payment_intent_for_purchase(): void
    {
        $paymentIntents = $this->createMock(PaymentIntentService::class);
        $paymentIntents->expects($this->once())
            ->method('create')
            ->with(
                $this->callback(function (array $params): bool {
                    return $params['amount'] === 19900
                        && $params['currency'] === 'usd'
                        && $params['capture_method'] === 'automatic'
                        && $params['payment_method'] === 'pm_test';
                }),
                $this->anything()
            )
            ->willReturn(\Stripe\PaymentIntent::constructFrom([
                'object' => 'payment_intent',
                'id' => 'pi_test',
                'status' => 'succeeded',
                'latest_charge' => 'ch_test',
            ]));

        $client = $this->createMock(StripeClient::class);
        $client->paymentIntents = $paymentIntents;

        $request = new PurchaseRequest(new Client(), new HttpRequest());
        $request->initialize([
            'apiKey' => 'sk_test_example',
            'currency' => 'USD',
            'paymentMethod' => 'pm_test',
        ]);
        $request->setMoney(new Money(19900, new Currency('USD')));
        $request->setStripeClient($client);

        $response = $request->send();

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('ch_test', $response->getTransactionReference());
    }
}
