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
        if ($cleanTracker === '' || $cleanSig === '') {
            return false;
        }

        $secrets = array_unique(array_filter([
            trim((string)($this->config['v1Secret'] ?? '')),
            trim((string)($this->config['webhookSecret'] ?? '')),
        ], static fn(string $s): bool => $s !== ''));

        if (empty($secrets)) {
            return false;
        }

        foreach ($secrets as $secret) {
            $expected = hash_hmac('sha256', $cleanTracker, $secret);
            if (hash_equals($expected, $cleanSig) || hash_equals($expected, strtolower($cleanSig))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Verifies incoming webhook request signatures against raw body payload.
     * Supports official Safepay HMAC-SHA256, HMAC-SHA512, and timestamped v2 (sha256=) formats.
     *
     * @param string $data Raw php://input request body
     * @param string $signature Signature from X-SFPY-SIGNATURE header
     * @param string $timestamp Optional X-SFPY-TIMESTAMP header for v2 webhook deliveries
     * @return bool True if authentic
     */
    public function webhook(string $data, string $signature, string $timestamp = ''): bool
    {
        $cleanSig = trim($signature);
        if ($data === '' || $cleanSig === '') {
            return false;
        }

        $secrets = array_unique(array_filter([
            trim((string)($this->config['webhookSecret'] ?? '')),
            trim((string)($this->config['v1Secret'] ?? '')),
        ], static fn(string $s): bool => $s !== ''));

        if (empty($secrets)) {
            return false;
        }

        // Support both exact raw body bytes and trimmed body
        $bodies = ($data !== trim($data)) ? [$data, trim($data)] : [$data];
        $ts = trim($timestamp);

        foreach ($secrets as $secret) {
            // 1. Official v2 timestamped format: X-SFPY-SIGNATURE: sha256=<hex> with X-SFPY-TIMESTAMP
            if ($ts !== '' && str_starts_with($cleanSig, 'sha256=')) {
                $parsedTs = strtotime($ts);
                if ($parsedTs !== false && abs(time() - $parsedTs) <= 300) {
                    $decodedSecret = base64_decode($secret, true);
                    $keyCandidates = ($decodedSecret !== false && $decodedSecret !== '') ? [$decodedSecret, $secret] : [$secret];
                    foreach ($keyCandidates as $key) {
                        foreach ($bodies as $body) {
                            $expectedV2 = 'sha256=' . hash_hmac('sha256', $ts . '.' . $body, $key);
                            if (hash_equals($expectedV2, $cleanSig)) {
                                return true;
                            }
                        }
                    }
                }
            }

            // 2. Official safepay-php / Safepay Node SDK formats (HMAC-SHA256 & HMAC-SHA512 hex)
            foreach ($bodies as $body) {
                $expected256 = hash_hmac('sha256', $body, $secret);
                $expected512 = hash_hmac('sha512', $body, $secret);
                if (
                    hash_equals($expected256, $cleanSig) ||
                    hash_equals('sha256=' . $expected256, $cleanSig) ||
                    hash_equals($expected512, $cleanSig)
                ) {
                    return true;
                }
            }
        }

        return false;
    }
}
