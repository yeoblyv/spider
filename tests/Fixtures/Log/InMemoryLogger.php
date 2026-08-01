<?php

declare(strict_types=1);

namespace Tests\Fixtures\Log;

use Psr\Log\AbstractLogger;

/** Captures every log() call for assertions, per docs/testing.md §4. */
final class InMemoryLogger extends AbstractLogger
{
    /** @var list<array{level: mixed, message: string, context: array<string, mixed>}> */
    private array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => $level, 'message' => (string)$message, 'context' => $context];
    }

    /** @return list<array{level: mixed, message: string, context: array<string, mixed>}> */
    public function records(): array
    {
        return $this->records;
    }

    /** @return array{level: mixed, message: string, context: array<string, mixed>}|null */
    public function last(): ?array
    {
        return $this->records[array_key_last($this->records)] ?? null;
    }
}
