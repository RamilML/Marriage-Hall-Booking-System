<?php

declare(strict_types=1);

namespace App\Integration\Stub;

use RuntimeException;

final class StubStore
{
    public function __construct(
        private readonly string $filePath,
        private readonly string $fixturesPath,
    ) {
    }

    /**
     * @return array{venues: array<int, array<string, mixed>>, bookings: array<int, array<string, mixed>>}
     */
    public function read(): array
    {
        $this->ensureInitialized();

        $handle = fopen($this->filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Cannot open stub storage file: ' . $this->filePath);
        }

        try {
            flock($handle, LOCK_SH);
            $content = stream_get_contents($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }

        $data = json_decode((string) $content, true);
        if (!is_array($data)) {
            return $this->loadDefaults();
        }

        return [
            'venues' => is_array($data['venues'] ?? null) ? $data['venues'] : [],
            'bookings' => is_array($data['bookings'] ?? null) ? $data['bookings'] : [],
        ];
    }

    /**
     * @param callable(array{venues: array<int, array<string, mixed>>, bookings: array<int, array<string, mixed>>}): array{venues: array<int, array<string, mixed>>, bookings: array<int, array<string, mixed>>} $mutator
     */
    public function update(callable $mutator): void
    {
        $this->ensureInitialized();

        $handle = fopen($this->filePath, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Cannot open stub storage file for update: ' . $this->filePath);
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Cannot acquire lock on stub storage file.');
            }

            $raw = stream_get_contents($handle);
            $data = json_decode((string) $raw, true);
            if (!is_array($data)) {
                $data = $this->loadDefaults();
            }

            $updated = $mutator([
                'venues' => is_array($data['venues'] ?? null) ? $data['venues'] : [],
                'bookings' => is_array($data['bookings'] ?? null) ? $data['bookings'] : [],
            ]);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($updated, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param array<string, int> $userIds
     */
    public function reset(array $userIds = []): void
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $defaults = $this->loadDefaults($userIds);
        $handle = fopen($this->filePath, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Cannot reset stub storage file: ' . $this->filePath);
        }

        try {
            flock($handle, LOCK_EX);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($defaults, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }

    private function ensureInitialized(): void
    {
        if (is_file($this->filePath) && filesize($this->filePath) > 0) {
            return;
        }

        $this->reset();
    }

    /**
     * @param array<string, int> $userIds
     * @return array{venues: array<int, array<string, mixed>>, bookings: array<int, array<string, mixed>>}
     */
    private function loadDefaults(array $userIds = []): array
    {
        if (!is_file($this->fixturesPath)) {
            return ['venues' => [], 'bookings' => []];
        }

        $builder = require $this->fixturesPath;
        if (is_callable($builder)) {
            return $builder($userIds);
        }

        return is_array($builder) ? $builder : ['venues' => [], 'bookings' => []];
    }
}
