<?php

declare(strict_types=1);

namespace App;

final class Autoloader
{
    public static function register(string $baseDir): void
    {
        $srcDir = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR;

        spl_autoload_register(static function (string $class) use ($srcDir): void {
            $prefix = 'App\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relativeClass = substr($class, strlen($prefix));
            $file = $srcDir . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
