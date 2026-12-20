<?php

declare(strict_types=1);

/*
 * One worker process for SecurityCounterConcurrencyTest. It connects to the
 * MySQL test schema, waits for a shared start time so all workers hit the
 * database together, runs one scenario and prints a JSON summary.
 *
 * Usage: php counter_worker.php <scenario> <barrier> <calls> <limit> <key>
 */

use Psr\Log\NullLogger;
use Spider\Clock\SystemClock;
use Spider\Database\MySQL\Connection;
use Spider\Http\RateLimit\DatabaseRateLimiter;
use Spider\Security\Auth\Throttle\DatabaseThrottleStore;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\DatabaseTokenRepository;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

/** @var list<string> $arguments */
$arguments = $_SERVER['argv'] ?? [];
[, $scenario, $barrier, $calls, $limit, $key] = $arguments + [null, '', '0', '1', '1', ''];

$env = static fn (string $name, string $default): string => getenv($name) === false ? $default : (string) getenv($name);
$db = new Connection(
    $env('SPIDER_TEST_MYSQL_HOST', '127.0.0.1'),
    $env('SPIDER_TEST_MYSQL_DATABASE', 'spider_test'),
    $env('SPIDER_TEST_MYSQL_USER', 'root'),
    $env('SPIDER_TEST_MYSQL_PASSWORD', ''),
    (int) $env('SPIDER_TEST_MYSQL_PORT', '3306'),
    new NullLogger(),
);
$clock = new SystemClock();

// Open the connection before the barrier so connecting does not spread the start.
$db->query('SELECT 1');

while (microtime(true) < (float) $barrier) {
    usleep(200);
}

$result = ['ok' => 0, 'denied' => 0, 'values' => [], 'errors' => []];
for ($i = 0; $i < (int) $calls; $i++) {
    try {
        switch ($scenario) {
            case 'limiter':
                $decision = (new DatabaseRateLimiter($db, $clock))->hit($key, (int) $limit, 60);
                $decision->allowed ? $result['ok']++ : $result['denied']++;
                break;
            case 'throttle':
                $result['values'][] = (new DatabaseThrottleStore($db))->increment($key, $clock->now())->attempts;
                $result['ok']++;
                break;
            case 'reserve':
                // A frozen clock, so every worker sees the same lockout window.
                $frozen = new FixedClock(new DateTimeImmutable('2026-12-20T10:00:00+00:00'));
                (new Throttler(new DatabaseThrottleStore($db), $frozen))->reserve($key) ? $result['ok']++ : $result['denied']++;
                break;
            case 'rotate':
                $service = new TokenService(new DatabaseTokenRepository($db, $clock), new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1)), $clock);
                $service->rotate($key);
                $result['ok']++;
                break;
            default:
                throw new InvalidArgumentException("Unknown scenario: {$scenario}");
        }
    } catch (Throwable $e) {
        $result['errors'][] = $e::class;
    }
}

echo json_encode($result), "\n";
