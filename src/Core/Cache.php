<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Cache
{
    private static ?string $dir = null;

    private static function getDir(): string
    {
        if (self::$dir === null) {
            self::$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gc_cache';
            if (!is_dir(self::$dir)) {
                @mkdir(self::$dir, 0777, true);
            }
        }
        return self::$dir;
    }

    private static function getEncryptionKey(): ?string
    {
        $secret = Env::get('APP_SECRET', '');
        if ($secret === '' || !function_exists('sodium_crypto_secretbox')) {
            return null;
        }
        return sodium_crypto_generichash('cache:' . $secret, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    public static function get(string $key): mixed
    {
        $file = self::getDir() . DIRECTORY_SEPARATOR . md5($key) . '.cache';
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            if ($raw !== false) {
                $decoded = @json_decode($raw, true);
                if (is_array($decoded) && isset($decoded['enc']) && is_string($decoded['enc'])) {
                    $encKey = self::getEncryptionKey();
                    $cipherRaw = base64_decode($decoded['enc'], true);
                    if ($encKey !== null && $cipherRaw !== false && strlen($cipherRaw) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
                        $nonce = substr($cipherRaw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
                        $cipher = substr($cipherRaw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
                        $plain = sodium_crypto_secretbox_open($cipher, $nonce, $encKey);
                        $decoded = ($plain !== false) ? @json_decode($plain, true) : null;
                    } else {
                        $decoded = null;
                    }
                }
                if (is_array($decoded) && array_key_exists('data', $decoded)) {
                    $expiresAt = (int)($decoded['expires_at'] ?? 0);
                    if ($expiresAt === 0 || $expiresAt > time()) {
                        return $decoded['data'];
                    }
                    @unlink($file);
                }
            }
        }
        return null;
    }

    public static function set(string $key, mixed $value, int $ttlSeconds = 3600): void
    {
        $file = self::getDir() . DIRECTORY_SEPARATOR . md5($key) . '.cache';
        $payload = json_encode([
            'data'       => $value,
            'expires_at' => ($ttlSeconds > 0) ? (time() + $ttlSeconds) : 0,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($payload !== false) {
            $encKey = self::getEncryptionKey();
            if ($encKey !== null) {
                $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
                $cipher = sodium_crypto_secretbox($payload, $nonce, $encKey);
                $envelope = json_encode(['enc' => base64_encode($nonce . $cipher)]);
                if ($envelope !== false) {
                    $payload = $envelope;
                }
            }
            @file_put_contents($file, $payload, LOCK_EX);
        }
    }

    public static function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $cached = self::get($key);
        if ($cached !== null) {
            return $cached;
        }

        try {
            $data = $callback();
            if ($data !== null) {
                self::set($key, $data, $ttlSeconds);
            }
            return $data;
        } catch (Throwable $e) {
            Logger::error("Cache computation failed for key: {$key}", ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public static function forget(string $key): void
    {
        $file = self::getDir() . DIRECTORY_SEPARATOR . md5($key) . '.cache';
        if (is_file($file)) {
            @unlink($file);
        }
    }

    public static function flush(): void
    {
        $dir = self::getDir();
        $files = glob($dir . DIRECTORY_SEPARATOR . '*.cache');
        if ($files !== false) {
            foreach ($files as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }
}
