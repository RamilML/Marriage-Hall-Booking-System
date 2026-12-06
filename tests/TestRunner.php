<?php

declare(strict_types=1);

namespace Tests;

use Throwable;

final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;

    /**
     * @param array<int, class-string<TestCase>> $testClasses
     */
    public function run(array $testClasses): int
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        try {
            foreach ($testClasses as $class) {
                $methods = array_filter(
                    get_class_methods($class),
                    static fn(string $m): bool => str_starts_with($m, 'test')
                );

                foreach ($methods as $method) {
                    /** @var TestCase $instance */
                    $instance = new $class();
                    try {
                        $instance->setUp();
                        $instance->$method();
                        $this->passed++;
                        echo "[PASS] {$class}::{$method}\n";
                    } catch (Throwable $e) {
                        $this->failed++;
                        echo "[FAIL] {$class}::{$method} -> {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})\n";
                    } finally {
                        $instance->tearDown();
                    }
                }
            }
        } finally {
            restore_error_handler();
        }

        echo "\nИтого: пройдено {$this->passed}, провалено {$this->failed}.\n";
        return $this->failed === 0 ? 0 : 1;
    }
}
