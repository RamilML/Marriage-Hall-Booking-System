<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private array $items = [];

    public function __construct(string $basePath, array $overrides = [])
    {
        $this->loadEnv($basePath . DIRECTORY_SEPARATOR . '.env');

        foreach (['app', 'database', 'integration', 'mail'] as $section) {
            $file = $basePath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . $section . '.php';
            if (is_file($file)) {
                $this->items[$section] = require $file;
            }
        }

        if ($overrides !== []) {
            $this->items = array_replace_recursive($this->items, $overrides);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->items;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    private function loadEnv(string $envPath): void
    {
        if (!is_file($envPath)) {
            return;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }

            $name = trim(substr($trimmed, 0, $pos));
            $value = trim(substr($trimmed, $pos + 1));

            if ($name === '' || array_key_exists($name, $_ENV) || getenv($name) !== false) {
                continue;
            }

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$name] = $value;
        }
    }
}
