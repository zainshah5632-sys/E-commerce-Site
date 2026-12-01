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
        $isLocal = (Env::get('APP_ENV', 'production') === 'local');

        $envKey = trim((string)(Env::get('SAFEPAY_PUBLIC_KEY') ?? ''));
        $settingKey = trim((string)SettingsRepository::get('safepay_public_key', ''));
        $apiKey = $envKey !== '' ? $envKey : ($settingKey !== '' ? $settingKey : ($isLocal ? 'sec_sandbox_placeholder_api_key' : ''));

        $envSecret = trim((string)(Env::get('SAFEPAY_SECRET_KEY') ?? ''));
        $settingSecret = trim((string)SettingsRepository::get('safepay_secret_key', ''));
        $v1Secret = $envSecret !== '' ? $envSecret : ($settingSecret !== '' ? $settingSecret : ($isLocal ? 'sandbox_placeholder_v1_secret_key' : ''));

        $envWh = trim((string)(Env::get('SAFEPAY_WEBHOOK_SECRET') ?? ''));
        $settingWh = trim((string)SettingsRepository::get('safepay_webhook_secret', ''));
        $whSecret = $envWh !== '' ? $envWh : ($settingWh !== '' ? $settingWh : $v1Secret);

        $this->config = array_merge([
            'environment'   => Env::get('SAFEPAY_ENV', (string)SettingsRepository::get('safepay_env', 'sandbox')),
            'apiKey'        => $apiKey,
            'v1Secret'      => $v1Secret,
            'webhookSecret' => $whSecret,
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
