<?php

declare(strict_types=1);

namespace Tests\Fixtures\Database;

use Spider\Database\DatabaseInterface;

/**
 * Decorates a database and runs a callback once, right before the first
 * statement that matches a pattern. The callback stands in for another
 * process whose writes land between two of our statements. It must use the
 * inner database, or the decorator would recurse.
 *
 * transaction() is delegated, so both sides share one transaction depth on
 * the inner connection.
 */
final class InterleavingDatabase implements DatabaseInterface
{
    private bool $fired = false;

    /** @var \Closure(): mixed */
    private \Closure $interleave;

    /** @param callable(): mixed $interleave Writes of the simulated other process; its result is ignored. */
    public function __construct(
        private readonly DatabaseInterface $inner,
        private readonly string $pattern,
        callable $interleave,
    ) {
        $this->interleave = \Closure::fromCallable($interleave);
    }

    public function fired(): bool
    {
        return $this->fired;
    }

    /** @param array<int|string, mixed> $params */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        if (!$this->fired && preg_match($this->pattern, ltrim($sql)) === 1) {
            $this->fired = true;
            ($this->interleave)();
        }

        return $this->inner->query($sql, $params);
    }

    public function lastInsertId(): string
    {
        return $this->inner->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        return $this->inner->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->inner->commit();
    }

    public function rollBack(): bool
    {
        return $this->inner->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->inner->inTransaction();
    }

    public function transaction(callable $callback): mixed
    {
        return $this->inner->transaction($callback);
    }
}
