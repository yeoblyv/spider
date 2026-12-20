<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Throttle;

use Spider\Database\DatabaseInterface;
use Spider\Database\Identifier;
use Spider\Database\Query;

/**
 * {@see ThrottleStoreInterface} backed by the database; see Migrations/ for the
 * `login_throttle` table this expects.
 *
 * Attempt counts are exact under concurrent requests: the counter is changed
 * by a single UPDATE in the database, never by writing back a value computed
 * in PHP. increment() must not run inside a caller's transaction, because the
 * row for a new key is created by an INSERT that has to commit on its own.
 *
 * @since 1.0.0
 */
final class DatabaseThrottleStore implements ThrottleStoreInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly string $table = 'login_throttle',
    ) {
    }

    public function get(string $key): ?ThrottleState
    {
        $row = $this->query()->where('throttle_key', $key)->first();

        return $row === null ? null : new ThrottleState((int)$row['attempts'], $this->parse((string)$row['last_attempt_at']));
    }

    /** @throws \RuntimeException When the attempt cannot be recorded. */
    public function increment(string $key, \DateTimeImmutable $when): ThrottleState
    {
        $whenValue = $this->format($when);
        $sql = sprintf(
            'UPDATE %1$s SET %2$s = %2$s + 1, %3$s = ? WHERE %4$s = ?',
            Identifier::quote($this->table),
            Identifier::quote('attempts'),
            Identifier::quote('last_attempt_at'),
            Identifier::quote('throttle_key'),
        );

        $failure = null;
        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $attempts = $this->db->transaction(function () use ($sql, $key, $whenValue): ?int {
                if ($this->db->query($sql, [$whenValue, $key])->rowCount() !== 1) {
                    return null;
                }
                $row = $this->query()->where('throttle_key', $key)->first();

                return $row === null ? null : (int)$row['attempts'];
            });

            if (is_int($attempts)) {
                return new ThrottleState($attempts, $when);
            }

            // No row yet: create a zero placeholder outside any transaction
            // and let the UPDATE count the attempt. A failed INSERT means a
            // parallel request created the row first.
            try {
                $this->query()->insert(['throttle_key' => $key, 'attempts' => 0, 'last_attempt_at' => $whenValue]);
            } catch (\RuntimeException $e) {
                $failure = $e;
            }
        }

        throw new \RuntimeException('Could not record the login attempt.', 0, $failure);
    }

    public function clear(string $key): void
    {
        $this->query()->where('throttle_key', $key)->delete();
    }

    public function prune(\DateTimeImmutable $before): int
    {
        return $this->query()->where('last_attempt_at', '<', $this->format($before))->delete();
    }

    private function query(): Query
    {
        return (new Query($this->db))->table($this->table);
    }

    private function format(\DateTimeImmutable $dt): string
    {
        return $dt->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }

    private function parse(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
    }
}
