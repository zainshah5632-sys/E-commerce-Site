<?php
declare(strict_types=1);

namespace App\Services\Safepay;

use App\Core\Env;
use App\Core\Logger;

final class Payments
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getBaseUrl(): string
    {
        $env = strtolower(trim((string)($this->config['environment'] ?? 'sandbox')));
        return ($env === 'live' || $env === 'production')
            ? 'https://api.getsafepay.com'
            : 'https://sandbox.api.getsafepay.com';
    }

    /**
     * Initializes a payment session and returns a tracker token.
     * Calls POST /order/v1/init per the official Safepay API reference.
     *
     * @param array{amount: float|int, currency?: string} $params
     * @return array{ok: bool, token?: string, data?: array, error?: string}
     */
    public function getToken(array $params): array
    {
        $url = $this->getBaseUrl() . '/order/v1/init';
        $apiKey = trim((string)($this->config['apiKey'] ?? ''));
        $amount = (float)($params['amount'] ?? 0);
        $currency = strtoupper((string)($params['currency'] ?? 'PKR'));
        $env = strtolower(trim((string)($this->config['environment'] ?? 'sandbox')));

        if ($apiKey === '') {
            return [
                'ok'    => false,
                'error' => 'Safepay Public Key (SAFEPAY_PUBLIC_KEY) is not configured.',
            ];
        }

        if ($amount <= 0) {
            return [
                'ok'    => false,
                'error' => 'Payment amount must be greater than zero.',
            ];
        }

        $payload = json_encode([
            'client'      => $apiKey,
            'amount'      => $amount,
            'currency'    => $currency,
            'environment' => ($env === 'live' || $env === 'production') ? 'production' : 'sandbox',
        ], JSON_UNESCAPED_SLASHES);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        $verifySsl = (Env::get('APP_ENV', 'production') !== 'local');

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
        ]);

        $raw = (string)curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '' && empty($raw)) {
            Logger::error('Safepay getToken cURL error', ['error' => $curlErr, 'url' => $url]);
            return [
                'ok'    => false,
                'error' => "Network error connecting to Safepay Gateway: {$curlErr}",
            ];
        }

        $res = json_decode($raw, true);
        if (!is_array($res)) {
            Logger::error('Safepay getToken invalid JSON response', ['http_code' => $httpCode, 'body' => substr($raw, 0, 500)]);
            return [
                'ok'    => false,
                'error' => 'Invalid response received from Safepay Gateway.',
            ];
        }

        // Token is inside data.token (e.g. track_...)
        $token = $res['data']['token'] ?? null;
        if ($httpCode >= 200 && $httpCode < 300 && !empty($token)) {
            return [
                'ok'    => true,
                'token' => (string)$token,
                'data'  => $res['data'] ?? [],
            ];
        }

        $errorMsg = $res['status']['message'] ?? ($res['message'] ?? 'Could not initialize Safepay payment session.');
        if (!empty($res['status']['errors']) && is_array($res['status']['errors'])) {
            $errorMsg .= ': ' . implode(', ', $res['status']['errors']);
        }

        Logger::warning('Safepay getToken rejected', ['http_code' => $httpCode, 'response' => $res]);
        return [
            'ok'    => false,
            'error' => $errorMsg,
        ];
    }

    /**
     * Queries payment/tracker details from Safepay server-side.
     * Checks GET /order/v1/{tracker} first, with fallback to /reporter/api/v1/payments/{tracker}.
     *
     * @param string $tracker
     * @return array{ok: bool, state?: string, amount?: float, currency?: string, client?: string, transaction?: array|null, data?: array, error?: string}
     */
    public function getPayment(string $tracker): array
    {
        $cleanTracker = trim($tracker);
        if ($cleanTracker === '') {
            return ['ok' => false, 'error' => 'Tracker token is empty.'];
        }

        $verifySsl = (Env::get('APP_ENV', 'production') !== 'local');
        $headers = ['Accept: application/json'];
        if (!empty($this->config['v1Secret'])) {
            $headers[] = 'X-SFPY-MERCHANT-SECRET: ' . $this->config['v1Secret'];
        }
        if (!empty($this->config['apiKey'])) {
            $headers[] = 'X-SFPY-API-KEY: ' . $this->config['apiKey'];
        }

        $endpoints = [
            $this->getBaseUrl() . '/order/v1/' . urlencode($cleanTracker),
            $this->getBaseUrl() . '/reporter/api/v1/payments/' . urlencode($cleanTracker),
        ];

        foreach ($endpoints as $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            ]);

            $raw = (string)curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            $res = json_decode($raw, true);
            if ($httpCode >= 200 && $httpCode < 300 && is_array($res) && !empty($res['data'])) {
                $data = $res['data'];
                $state = (string)($data['state'] ?? '');
                return [
                    'ok'          => true,
                    'state'       => $state,
                    'amount'      => isset($data['amount']) ? (float)$data['amount'] : null,
                    'currency'    => isset($data['currency']) ? strtoupper((string)$data['currency']) : null,
                    'client'      => isset($data['client']) ? (string)$data['client'] : null,
                    'transaction' => is_array($data['transaction'] ?? null) ? $data['transaction'] : null,
                    'data'        => $data,
                ];
            }
        }

        return [
            'ok'    => false,
            'error' => 'Could not verify tracker state from Safepay API.',
        ];
    }
}
