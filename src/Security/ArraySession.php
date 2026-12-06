<?php

declare(strict_types=1);

namespace App\Security;

final class ArraySession implements SessionInterface
{
    private array $data = [];
    private bool $started = false;

    public function start(): void
    {
        $this->started = true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->start();
        return $this->data[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->start();
        $this->data[$key] = $value;
    }

    public function has(string $key): bool
    {
        $this->start();
        return array_key_exists($key, $this->data);
    }

    public function remove(string $key): void
    {
        $this->start();
        unset($this->data[$key]);
    }

    public function regenerate(): void
    {
        $this->start();
    }

    public function destroy(): void
    {
        $this->data = [];
        $this->started = false;
    }
}
