<?php
declare(strict_types=1);

namespace App\Services\Safepay;

final class Checkout
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getComponentUrl(): string
    {
        $env = strtolower(trim((string)($this->config['environment'] ?? 'sandbox')));
        return ($env === 'live' || $env === 'production')
            ? 'https://www.getsafepay.com/components'
            : 'https://sandbox.api.getsafepay.com/components';
    }

    /**
     * Creates a hosted Safepay checkout redirection URL.
     * Follows the official getsafepay/safepay-php signature.
     *
     * @param array{token: string, order_id: string|int, source?: string, webhooks?: string, success_url: string, cancel_url: string} $params
     * @return array{result: string, redirect: string}
     */
    public function create(array $params): array
    {
        $token = (string)($params['token'] ?? '');
        $orderId = (string)($params['order_id'] ?? '');
        $source = (string)($params['source'] ?? 'custom');
        $webhooks = (string)($params['webhooks'] ?? 'true');
        $successUrl = (string)($params['success_url'] ?? '');
        $cancelUrl = (string)($params['cancel_url'] ?? '');
        $env = strtolower(trim((string)($this->config['environment'] ?? 'sandbox')));

        $queryParams = [
            'env'          => ($env === 'live' || $env === 'production') ? 'production' : 'sandbox',
            'beacon'       => $token,
            'source'       => $source,
            'order_id'     => $orderId,
            'redirect_url' => $successUrl,
            'cancel_url'   => $cancelUrl,
            'webhooks'     => $webhooks,
        ];

        $url = $this->getComponentUrl() . '?' . http_build_query($queryParams);

        return [
            'result'   => 'success',
            'redirect' => $url,
        ];
    }
}
