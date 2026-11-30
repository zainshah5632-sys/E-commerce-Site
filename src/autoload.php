<?php
declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    // Support official Safepay SDK namespace (Safepay\Safepay, Safepay\Payments, etc.)
    if (str_starts_with($class, 'Safepay\\')) {
        $relativeClass = substr($class, 8);
        $appClass = 'App\\Services\\Safepay\\' . $relativeClass;
        if (!class_exists($appClass, false)) {
            $file = __DIR__ . '/Services/Safepay/' . str_replace('\\', '/', $relativeClass) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
        if (class_exists($appClass, false) && !class_exists($class, false)) {
            class_alias($appClass, $class);
            return;
        }
    }

    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
