<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Throttle;

use Spider\Database\DatabaseInterface;
use Spider\Database\Query;

/** {@see ThrottleStoreInterface} backed by the query builder; see Migrations/ for the `login_throttle` table this expects. */
final class DatabaseThrottleStore implements ThrottleStoreInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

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

    public function increment(string $key, \DateTimeImmutable $when): ThrottleState
    {
        return $this->db->transaction(function () use ($key, $when) {
            $row = $this->query()->where('throttle_key', $key)->first();

            $attempts = $row === null ? 1 : (int)$row['attempts'] + 1;
            $columns = ['attempts' => $attempts, 'last_attempt_at' => $this->format($when)];

            if ($row === null) {
                $this->query()->insert(['throttle_key' => $key, ...$columns]);
            } else {
                $this->query()->where('throttle_key', $key)->update($columns);
            }

            return new ThrottleState($attempts, $when);
        });
    }

    public function clear(string $key): void
    {
        $this->query()->where('throttle_key', $key)->delete();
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
