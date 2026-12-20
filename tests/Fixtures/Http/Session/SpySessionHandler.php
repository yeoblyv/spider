<?php

declare(strict_types=1);

namespace Tests\Fixtures\Http\Session;

/** An in-memory session handler that records which callbacks PHP made. */
final class SpySessionHandler implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface
{
    /** @var array<string, string> */
    private array $data = [];

    /** @var list<string> */
    public array $calls = [];

    public function open(string $path, string $name): bool
    {
        $this->calls[] = 'open';

        return true;
    }

    public function close(): bool
    {
        $this->calls[] = 'close';

        return true;
    }

    public function read(string $id): string
    {
        $this->calls[] = 'read';

        return $this->data[$id] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        $this->calls[] = 'write';
        $this->data[$id] = $data;

        return true;
    }

    public function destroy(string $id): bool
    {
        unset($this->data[$id]);

        return true;
    }

    public function gc(int $max_lifetime): int
    {
        return 0;
    }

    public function validateId(string $id): bool
    {
        return isset($this->data[$id]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $this->calls[] = 'updateTimestamp';

        return true;
    }
}
