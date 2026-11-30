<?php
declare(strict_types=1);

namespace App\Services\Safepay;

final class Verify
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * Verifies the cryptographic HMAC SHA256 signature on the success/return callback.
     * Matches the official SDK `$Safepay->verify->signature($tracker, $signature)` helper.
     *
     * @param string $tracker Safepay transaction tracker
     * @param string $signature HMAC signature from Safepay (sig)
     * @return bool True if authentic and untampered
     */
    public function signature(string $tracker, string $signature): bool
    {
        $cleanTracker = trim($tracker);
        $cleanSig = trim($signature);
        $secret = trim((string)($this->config['v1Secret'] ?? ''));

        if ($cleanTracker === '' || $cleanSig === '' || $secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $cleanTracker, $secret);
        return hash_equals($expected, $cleanSig);
    }

    /**
     * Verifies incoming webhook request signatures against raw body payload.
     * Matches the official SDK `$Safepay->verify->webhook($data, $signature)` helper.
     *
     * @param string $data Raw php://input request body
     * @param string $signature Signature from HTTP_X_SFPY_SIGNATURE header
     * @return bool True if authentic
     */
    public function webhook(string $data, string $signature): bool
    {
        $cleanData = trim($data);
        $cleanSig = trim($signature);
        $secret = trim((string)($this->config['webhookSecret'] ?? ($this->config['v1Secret'] ?? '')));

        if ($cleanData === '' || $cleanSig === '' || $secret === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $cleanData, $secret);
        return hash_equals($expected, $cleanSig);
    }
}
