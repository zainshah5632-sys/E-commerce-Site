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

    public static function get(string $key): mixed
    {
        $file = self::getDir() . DIRECTORY_SEPARATOR . md5($key) . '.cache';
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            if ($raw !== false) {
                $decoded = @json_decode($raw, true);
                if ($decoded !== null && array_key_exists('data', $decoded)) {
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
