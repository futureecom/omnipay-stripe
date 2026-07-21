<?php

namespace Omnipay\Stripe;

use Omnipay\Common\AbstractGateway;
use Omnipay\Stripe\Message\Requests\AuthorizeRequest;
use Omnipay\Stripe\Message\Requests\CaptureRequest;
use Omnipay\Stripe\Message\Requests\CompleteAuthorizeRequest;
use Omnipay\Stripe\Message\Requests\CompletePurchaseRequest;
use Omnipay\Stripe\Message\Requests\CreateCardRequest;
use Omnipay\Stripe\Message\Requests\PurchaseRequest;
use Omnipay\Stripe\Message\Requests\RefundRequest;
use Omnipay\Stripe\Message\Requests\VoidRequest;

class Gateway extends AbstractGateway
{
    public function getName(): string
    {
        return 'Stripe Payment Intents';
    }

    public function getDefaultParameters(): array
    {
        return [
            'apiKey' => '',
            'publishableKey' => '',
            'stripeVersion' => null,
        ];
    }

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

    public function authorize(array $parameters = []): AuthorizeRequest
    {
        return $this->createRequest(AuthorizeRequest::class, $parameters);
    }

    public function capture(array $parameters = []): CaptureRequest
    {
        return $this->createRequest(CaptureRequest::class, $parameters);
    }

    public function completeAuthorize(array $parameters = []): CompleteAuthorizeRequest
    {
        return $this->createRequest(CompleteAuthorizeRequest::class, $parameters);
    }

    public function purchase(array $parameters = []): PurchaseRequest
    {
        return $this->createRequest(PurchaseRequest::class, $parameters);
    }

    public function completePurchase(array $parameters = []): CompletePurchaseRequest
    {
        return $this->createRequest(CompletePurchaseRequest::class, $parameters);
    }

    public function refund(array $parameters = []): RefundRequest
    {
        return $this->createRequest(RefundRequest::class, $parameters);
    }

    public function void(array $parameters = []): VoidRequest
    {
        return $this->createRequest(VoidRequest::class, $parameters);
    }

    public function createCard(array $parameters = []): CreateCardRequest
    {
        return $this->createRequest(CreateCardRequest::class, $parameters);
    }
}
