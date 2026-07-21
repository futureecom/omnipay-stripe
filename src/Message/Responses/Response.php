<?php

namespace Omnipay\Stripe\Message\Responses;

use Omnipay\Common\Message\AbstractResponse;
use Omnipay\Common\Message\RequestInterface;
use Omnipay\Stripe\Message\PaymentIntentHelper;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeObject;

class Response extends AbstractResponse
{
    public function __construct(RequestInterface $request, StripeObject|array|null $data)
    {
        $this->request = $request;
        $this->data = $this->normalizeData($data);
    }

    public static function fromStripeException(RequestInterface $request, ApiErrorException $exception): self
    {
        $payload = [
            'error' => [
                'message' => $exception->getMessage(),
                'code' => $exception->getStripeCode(),
                'type' => $exception->getError()->type ?? 'api_error',
            ],
        ];

        if ($exception->getError()->charge ?? null) {
            $payload['error']['charge'] = $exception->getError()->charge;
        }

        return new self($request, $payload);
    }

    public function isSuccessful(): bool
    {
        if ($this->isRedirect()) {
            return false;
        }

        if (isset($this->data['error'])) {
            return false;
        }

        $object = $this->data['object'] ?? null;

        return match ($object) {
            'payment_intent' => in_array($this->data['status'] ?? '', ['succeeded', 'requires_capture'], true),
            'charge' => ($this->data['paid'] ?? false) === true,
            'refund' => ($this->data['status'] ?? '') === 'succeeded',
            'customer' => isset($this->data['id']),
            default => !isset($this->data['error']),
        };
    }

    public function isRedirect(): bool
    {
        if (($this->data['object'] ?? null) !== 'payment_intent') {
            return false;
        }

        return in_array($this->data['status'] ?? '', ['requires_action', 'requires_source_action'], true);
    }

    public function getRedirectUrl(): ?string
    {
        return $this->data['next_action']['redirect_to_url']['url'] ?? null;
    }

    public function getRedirectMethod(): string
    {
        return 'GET';
    }

    public function getRedirectData(): ?array
    {
        return null;
    }

    public function getTransactionReference(): ?string
    {
        if (isset($this->data['error']['charge'])) {
            return $this->data['error']['charge'];
        }

        return match ($this->data['object'] ?? null) {
            'payment_intent' => PaymentIntentHelper::chargeIdFromPaymentIntent(
                \Stripe\PaymentIntent::constructFrom($this->data)
            ),
            'charge' => $this->data['id'] ?? null,
            'refund' => $this->data['charge'] ?? null,
            default => $this->data['id'] ?? null,
        };
    }

    public function getPaymentIntentReference(): ?string
    {
        return ($this->data['object'] ?? null) === 'payment_intent'
            ? ($this->data['id'] ?? null)
            : null;
    }

    public function getClientSecret(): ?string
    {
        return ($this->data['object'] ?? null) === 'payment_intent'
            ? ($this->data['client_secret'] ?? null)
            : null;
    }

    public function getStripeStatus(): ?string
    {
        return is_string($this->data['status'] ?? null) ? $this->data['status'] : null;
    }

    public function getNextActionType(): ?string
    {
        return is_string($this->data['next_action']['type'] ?? null)
            ? $this->data['next_action']['type']
            : null;
    }

    public function getCardReference(): ?string
    {
        if (($this->data['object'] ?? null) === 'customer') {
            if (!empty($this->data['default_source'])) {
                return $this->data['default_source'];
            }

            $card = $this->data['sources']['data'][0] ?? null;
            if (is_array($card) && !empty($card['id'])) {
                return $card['id'];
            }
        }

        if (($this->data['object'] ?? null) === 'card' && !empty($this->data['id'])) {
            return $this->data['id'];
        }

        return null;
    }

    public function getCustomerReference(): ?string
    {
        if (($this->data['object'] ?? null) === 'customer') {
            return $this->data['id'] ?? null;
        }

        return $this->data['customer'] ?? null;
    }

    public function getMessage(): ?string
    {
        if (!$this->isSuccessful() && isset($this->data['error']['message'])) {
            return $this->data['error']['message'];
        }

        return null;
    }

    public function getCode(): ?string
    {
        if (!$this->isSuccessful() && isset($this->data['error']['code'])) {
            return $this->data['error']['code'];
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * @param StripeObject|array<string, mixed>|null $data
     * @return array<string, mixed>
     */
    private function normalizeData(StripeObject|array|null $data): array
    {
        if ($data === null) {
            return [];
        }

        if ($data instanceof StripeObject) {
            return json_decode(json_encode($data, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        }

        return $data;
    }
}
