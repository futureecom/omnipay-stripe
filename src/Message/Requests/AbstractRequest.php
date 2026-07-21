<?php

namespace Omnipay\Stripe\Message\Requests;

use Money\Money;
use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\AbstractRequest as OmnipayAbstractRequest;
use Omnipay\Stripe\Message\PaymentIntentHelper;
use Omnipay\Stripe\Message\Responses\Response;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Stripe\StripeObject;

abstract class AbstractRequest extends OmnipayAbstractRequest
{
    protected ?StripeClient $stripeClient = null;

    public function getApiKey(): string
    {
        return (string) ($this->getParameter('apiKey') ?? '');
    }

    public function setApiKey(string $value): self
    {
        return $this->setParameter('apiKey', $value);
    }

    public function getPublishableKey(): string
    {
        return (string) ($this->getParameter('publishableKey') ?? '');
    }

    public function setPublishableKey(string $value): self
    {
        return $this->setParameter('publishableKey', $value);
    }

    public function getStripeVersion(): ?string
    {
        return $this->getParameter('stripeVersion');
    }

    public function setStripeVersion(?string $value): self
    {
        return $this->setParameter('stripeVersion', $value);
    }

    /**
     * Platform payment entities pass a Money instance as `money`.
     */
    public function setMoney(Money $money): self
    {
        $this->setParameter('amount', $money);
        $this->setCurrency($money->getCurrency()->getCode());

        return $this;
    }

    public function getSource(): mixed
    {
        return $this->getParameter('source');
    }

    public function setSource(mixed $value): self
    {
        return $this->setParameter('source', $value);
    }

    public function getConfirmationToken(): ?string
    {
        $value = $this->getParameter('confirmationToken') ?? $this->getParameter('confirmation_token');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function setConfirmationToken(?string $value): self
    {
        return $this->setParameter('confirmationToken', $value);
    }

    public function setConfirmation_token(?string $value): self
    {
        return $this->setConfirmationToken($value);
    }

    public function getIdempotencyKey(): ?string
    {
        $value = $this->getParameter('idempotencyKey') ?? $this->getParameter('idempotency_key');

        return is_string($value) && $value !== '' ? $value : null;
    }

    public function setIdempotencyKey(?string $value): self
    {
        return $this->setParameter('idempotencyKey', $value);
    }

    public function setIdempotency_key(?string $value): self
    {
        return $this->setIdempotencyKey($value);
    }

    public function getCustomerReference(): ?string
    {
        return $this->getParameter('customerReference');
    }

    public function setCustomerReference(?string $value): self
    {
        return $this->setParameter('customerReference', $value);
    }

    public function getMetadata(): mixed
    {
        return $this->getParameter('metadata');
    }

    public function setMetadata(mixed $value): self
    {
        return $this->setParameter('metadata', $value);
    }

    public function getData()
    {
        return [];
    }

    public function sendData($data)
    {
        try {
            $stripeObject = $this->sendStripeRequest();

            return $this->response = new Response($this, $stripeObject);
        } catch (ApiErrorException $exception) {
            return $this->response = Response::fromStripeException($this, $exception);
        }
    }

    abstract protected function sendStripeRequest(): StripeObject;

    protected function getStripeClient(): StripeClient
    {
        if ($this->stripeClient !== null) {
            return $this->stripeClient;
        }

        $apiKey = $this->getApiKey();
        if ($apiKey === '') {
            throw new InvalidRequestException('The apiKey parameter is required');
        }

        $config = ['api_key' => $apiKey];
        if ($this->getStripeVersion()) {
            $config['stripe_version'] = $this->getStripeVersion();
        }

        return $this->stripeClient = new StripeClient($config);
    }

    public function setStripeClient(StripeClient $client): self
    {
        $this->stripeClient = $client;

        return $this;
    }

    protected function paymentIntentParams(string $captureMethod): array
    {
        $this->validate('amount', 'currency');

        $params = [
            'amount' => $this->getAmountInteger(),
            'currency' => strtolower((string) $this->getCurrency()),
            'capture_method' => $captureMethod,
            'confirm' => true,
            'payment_method_types' => ['card'],
            'use_stripe_sdk' => true,
        ];

        if ($this->getDescription()) {
            $params['description'] = $this->getDescription();
        }

        if ($this->getMetadata()) {
            $params['metadata'] = $this->getMetadata();
        }

        if ($this->getTransactionId()) {
            $params['metadata'] = array_merge($params['metadata'] ?? [], [
                'order_number' => $this->getTransactionId(),
            ]);
        }

        if ($confirmationToken = $this->getConfirmationToken()) {
            $params['confirmation_token'] = $confirmationToken;
        } else {
            $paymentMethodId = $this->resolvePaymentMethodId();
            if ($paymentMethodId === null) {
                $this->validate('source');
            } else {
                $params['payment_method'] = $paymentMethodId;
            }
        }

        if ($this->getCustomerReference()) {
            $params['customer'] = $this->getCustomerReference();
        }

        return $params;
    }

    protected function resolvePaymentMethodId(): ?string
    {
        if ($this->getPaymentMethod()) {
            return (string) $this->getPaymentMethod();
        }

        foreach ([$this->getSource(), $this->getToken(), $this->getCardReference()] as $candidate) {
            if (!is_string($candidate) || $candidate === '') {
                continue;
            }

            if (str_starts_with($candidate, 'pm_')) {
                return $candidate;
            }

            if (str_starts_with($candidate, 'tok_')) {
                return $this->createPaymentMethodFromToken($candidate)->id;
            }
        }

        if ($this->getCard()) {
            throw new InvalidRequestException('Raw card data is not supported. Provide a token or payment method.');
        }

        return null;
    }

    protected function createPaymentMethodFromToken(string $tokenId): StripeObject
    {
        return $this->getStripeClient()->paymentMethods->create([
            'type' => 'card',
            'card' => ['token' => $tokenId],
        ]);
    }

    protected function resolveChargeId(string $reference): string
    {
        if (str_starts_with($reference, 'ch_')) {
            return $reference;
        }

        if (str_starts_with($reference, 'pi_')) {
            $paymentIntent = $this->getStripeClient()->paymentIntents->retrieve($reference, [
                'expand' => ['latest_charge'],
            ]);

            return \Omnipay\Stripe\Message\PaymentIntentHelper::chargeIdFromPaymentIntent($paymentIntent)
                ?? throw new InvalidRequestException("Payment intent {$reference} does not have a charge.");
        }

        throw new InvalidRequestException("Unsupported Stripe transaction reference: {$reference}");
    }

    protected function resolvePaymentIntentId(string $reference): ?string
    {
        if (str_starts_with($reference, 'pi_')) {
            return $reference;
        }

        if (str_starts_with($reference, 'ch_')) {
            $charge = $this->getStripeClient()->charges->retrieve($reference);

            if (is_string($charge->payment_intent) && $charge->payment_intent !== '') {
                return $charge->payment_intent;
            }
        }

        return null;
    }

    /**
     * @return array{idempotency_key?: string}
     */
    protected function requestOptions(): array
    {
        $key = $this->getIdempotencyKey();

        return $key === null ? [] : ['idempotency_key' => $key];
    }
}
