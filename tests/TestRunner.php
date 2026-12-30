<?php

declare(strict_types=1);

final class TestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    /** @var list<string> */
    private array $failures = [];

    public function test(string $name, callable $fn): void
    {
        try {
            $fn();
            $this->passed++;
            echo "  [PASS] {$name}\n";
        } catch (Throwable $e) {
            $this->failed++;
            $msg = "{$name}: {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})";
            $this->failures[] = $msg;
            echo "  [FAIL] {$msg}\n";
        }
    }

    public function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $prefix = $message !== '' ? "{$message} - " : '';
            throw new RuntimeException(
                $prefix . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)
            );
        }
    }

    public function assertTrue(bool $condition, string $message = 'Expected true'): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function assertFalse(bool $condition, string $message = 'Expected false'): void
    {
        if ($condition) {
            throw new RuntimeException($message);
        }
    }

    public function summary(): int
    {
        $total = $this->passed + $this->failed;
        echo "\nSummary: {$this->passed}/{$total} passed, {$this->failed} failed.\n";
        return $this->failed === 0 ? 0 : 1;
    }
}
