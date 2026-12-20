<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Shared {@see DatabaseInterface::transaction()} implementation for drivers.
 *
 * A nested transaction() call reuses the outermost transaction rather than
 * starting a new one: PDO has no portable nested-transaction support without
 * driver-specific savepoints, so a nested call's failure really means "roll
 * back the whole outer transaction", which re-throwing up to the outermost
 * call achieves correctly.
 *
 * @phpstan-require-implements DatabaseInterface
 */
trait TransactionalTrait
{
    private int $transactionDepth = 0;

    public function transaction(callable $callback): mixed
    {
        if ($this->transactionDepth === 0) {
            $this->beginTransaction();
        }
        $this->transactionDepth++;

        try {
            $result = $callback();
        } catch (\Throwable $e) {
            $this->transactionDepth--;
            if ($this->transactionDepth === 0 && $this->inTransaction()) {
                try {
                    $this->rollBack();
                } catch (\Throwable) {
                    // Preserve the callback exception when rollback itself fails.
                }
            }
            throw $e;
        }

        $this->transactionDepth--;
        if ($this->transactionDepth === 0 && $this->inTransaction()) {
            $this->commit();
        }
        return $result;
    }
}
