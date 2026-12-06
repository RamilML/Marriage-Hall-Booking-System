<?php

declare(strict_types=1);

namespace App\Security;

final class RateLimiter
{
    /** @var array<string, array<int, int>> */
    private array $memoryStore = [];

    public function __construct(private readonly ?string $storageDir = null)
    {
        if ($this->storageDir !== null && !is_dir($this->storageDir)) {
            mkdir($this->storageDir, 0775, true);
        }
    }

    public function tooManyAttempts(string $key, int $maxAttempts, int $windowSeconds, ?int $now = null): bool
    {
        $now ??= time();
        $attempts = $this->prune($this->readAttempts($key), $now, $windowSeconds);
        return count($attempts) >= $maxAttempts;
    }

    public function hit(string $key, int $windowSeconds, ?int $now = null): int
    {
        $now ??= time();
        $attempts = $this->prune($this->readAttempts($key), $now, $windowSeconds);
        $attempts[] = $now;
        $this->writeAttempts($key, $attempts);
        return count($attempts);
    }

    public function remainingAttempts(string $key, int $maxAttempts, int $windowSeconds, ?int $now = null): int
    {
        $now ??= time();
        $attempts = $this->prune($this->readAttempts($key), $now, $windowSeconds);
        return max(0, $maxAttempts - count($attempts));
    }

    public function availableIn(string $key, int $windowSeconds, ?int $now = null): int
    {
        $now ??= time();
        $attempts = $this->prune($this->readAttempts($key), $now, $windowSeconds);
        if ($attempts === []) {
            return 0;
        }

        $oldest = min($attempts);
        return max(1, ($oldest + $windowSeconds) - $now);
    }

    public function clear(string $key): void
    {
        if ($this->storageDir === null) {
            unset($this->memoryStore[$key]);
            return;
        }

        $file = $this->filePath($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    /**
     * @param array<int, int> $attempts
     * @return array<int, int>
     */
    private function prune(array $attempts, int $now, int $windowSeconds): array
    {
        $cutoff = $now - $windowSeconds;
        return array_values(array_filter(
            $attempts,
            static fn(int $ts): bool => $ts > $cutoff
        ));
    }

    /**
     * @return array<int, int>
     */
    private function readAttempts(string $key): array
    {
        if ($this->storageDir === null) {
            return $this->memoryStore[$key] ?? [];
        }

        $file = $this->filePath($key);
        if (!is_file($file)) {
            return [];
        }

        $raw = @file_get_contents($file);
        if ($raw === false || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_map('intval', $decoded);
    }

    /**
     * @param array<int, int> $attempts
     */
    private function writeAttempts(string $key, array $attempts): void
    {
        if ($this->storageDir === null) {
            $this->memoryStore[$key] = $attempts;
            return;
        }

        $file = $this->filePath($key);
        $handle = @fopen($file, 'c+');
        if ($handle === false) {
            return;
        }

        if (flock($handle, LOCK_EX)) {
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($attempts));
            fflush($handle);
            flock($handle, LOCK_UN);
        }

        fclose($handle);
    }

    private function filePath(string $key): string
    {
        return rtrim((string) $this->storageDir, '/\\') . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }
}
