<?php
declare(strict_types=1);

namespace App\Services\Safepay;

use App\Core\Env;
use App\Repositories\SettingsRepository;

/**
 * Official Safepay PHP Gateway Integration
 * Reference: https://github.com/getsafepay/safepay-php-sample
 */
final class Safepay
{
    public Payments $payments;
    public Checkout $checkout;
    public Verify $verify;

    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'environment'   => Env::get('SAFEPAY_ENV', (string)SettingsRepository::get('safepay_env', 'sandbox')),
            'apiKey'        => Env::get('SAFEPAY_PUBLIC_KEY', (string)SettingsRepository::get('safepay_public_key', '')),
            'v1Secret'      => Env::get('SAFEPAY_SECRET_KEY', (string)SettingsRepository::get('safepay_secret_key', '')),
            'webhookSecret' => Env::get('SAFEPAY_WEBHOOK_SECRET', (string)SettingsRepository::get('safepay_webhook_secret', '')),
        ], $config);

        $this->payments = new Payments($this->config);
        $this->checkout = new Checkout($this->config);
        $this->verify   = new Verify($this->config);
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    public function isSandbox(): bool
    {
        $env = strtolower(trim((string)($this->config['environment'] ?? 'sandbox')));
        return ($env !== 'live' && $env !== 'production');
    }

    public function isConfigured(): bool
    {
        return !empty($this->config['apiKey']) && !empty($this->config['v1Secret']);
    }
}
