<?php

declare(strict_types=1);

namespace Tests\Integration\Concurrency;

use PHPUnit\Framework\TestCase;
use Spider\Clock\SystemClock;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\DatabaseTokenRepository;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenReuseException;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Database\TestDatabase;
use Tests\Fixtures\Security\Auth\TestIdentity;

/**
 * Starts 40 separate PHP processes that hit the database-backed security
 * counters at the same moment and checks that the limits hold exactly.
 * Separate processes, not forks: a forked child would share the parent's
 * open database connection. Runs only against MySQL.
 */
final class SecurityCounterConcurrencyTest extends TestCase
{
    private const PROCESSES = 40;
    private const WORKER = __DIR__ . '/../../Fixtures/Concurrency/counter_worker.php';

    private DatabaseInterface $db;

    protected function setUp(): void
    {
        if (!TestDatabase::mysqlConfigured()) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_HOST to run the concurrency tests against MySQL.');
        }

        $this->db = TestDatabase::create();
        $registry = new MigrationRegistry();
        $root = dirname(__DIR__, 3) . '/Spider';
        $registry->addPath($root . '/Http/RateLimit/Migrations');
        $registry->addPath($root . '/Security/Auth/Throttle/Migrations');
        $registry->addPath($root . '/Security/Token/Migrations');
        (new MigrationRunner($this->db, $registry))->up();
    }

    protected function tearDown(): void
    {
        if (isset($this->db)) {
            TestDatabase::release($this->db);
        }
    }

    public function test_rate_limit_holds_for_a_new_key(): void
    {
        $results = $this->runWorkers('limiter', 5, 10, 'ip-new');

        self::assertSame([], $this->errors($results));
        self::assertSame(10, array_sum(array_column($results, 'ok')));
        self::assertSame(200, $this->scalar('SELECT `hits` FROM `rate_limits` WHERE `limiter_key` = ?', ['ip-new']));
    }

    public function test_rate_limit_holds_across_a_window_reset(): void
    {
        $this->db->query(
            'INSERT INTO `rate_limits` (`limiter_key`, `hits`, `window_expires_at`) VALUES (?, ?, ?)',
            ['ip-reset', 10, gmdate('Y-m-d H:i:s', time() - 120)],
        );

        $results = $this->runWorkers('limiter', 1, 10, 'ip-reset');

        self::assertSame([], $this->errors($results));
        self::assertSame(10, array_sum(array_column($results, 'ok')));
        self::assertSame(40, $this->scalar('SELECT `hits` FROM `rate_limits` WHERE `limiter_key` = ?', ['ip-reset']));
    }

    public function test_login_throttle_counts_every_parallel_failure(): void
    {
        $results = $this->runWorkers('throttle', 5, 0, 'login-key');

        self::assertSame([], $this->errors($results));
        self::assertSame(200, $this->scalar('SELECT `attempts` FROM `login_throttle` WHERE `throttle_key` = ?', ['login-key']));
        $values = array_merge(...array_column($results, 'values'));
        sort($values);
        self::assertSame(range(1, 200), $values);
    }

    public function test_reserving_login_attempts_in_parallel_admits_at_most_one_past_the_budget(): void
    {
        $results = $this->runWorkers('reserve', 1, 0, 'acct:pair');

        self::assertSame([], $this->errors($results));
        $admitted = array_sum(array_column($results, 'ok'));
        // Three free attempts plus the one the elapsed delay allows.
        self::assertLessThanOrEqual(4, $admitted);
        self::assertGreaterThanOrEqual(3, $admitted);
    }

    public function test_a_refresh_token_rotates_once_under_parallel_use(): void
    {
        $clock = new SystemClock();
        $service = new TokenService(new DatabaseTokenRepository($this->db, $clock), new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1)), $clock);
        $issued = $service->issue(new TestIdentity(), [], 3600, TokenKind::Refresh);

        $results = $this->runWorkers('rotate', 1, 0, $issued->plaintext);

        $errors = $this->errors($results);
        self::assertSame(1, array_sum(array_column($results, 'ok')));
        self::assertCount(self::PROCESSES - 1, $errors);
        self::assertSame([TokenReuseException::class], array_values(array_unique($errors)));
        // The replays revoke the family after the winner stored its new pair.
        self::assertSame(0, $this->scalar('SELECT COUNT(*) FROM `tokens` WHERE `family` = ? AND `revoked_at` IS NULL', [$issued->family]));
    }

    /**
     * Start the workers, release them together at a shared time, and collect
     * their JSON summaries.
     *
     * @return list<array{ok: int, denied: int, values: list<int>, errors: list<string>}>
     */
    private function runWorkers(string $scenario, int $calls, int $limit, string $key): array
    {
        $barrier = sprintf('%.6F', microtime(true) + 2.0);
        $workers = [];
        for ($i = 0; $i < self::PROCESSES; $i++) {
            $out = (string) tempnam(sys_get_temp_dir(), 'spider-worker-out-');
            $err = (string) tempnam(sys_get_temp_dir(), 'spider-worker-err-');
            $process = proc_open(
                [PHP_BINARY, self::WORKER, $scenario, $barrier, (string) $calls, (string) $limit, $key],
                [0 => ['pipe', 'r'], 1 => ['file', $out, 'w'], 2 => ['file', $err, 'w']],
                $pipes,
            );
            self::assertIsResource($process);
            fclose($pipes[0]);
            $workers[] = [$process, $out, $err];
        }

        $results = [];
        foreach ($workers as [$process, $out, $err]) {
            $exit = proc_close($process);
            $stdout = (string) file_get_contents($out);
            $stderr = (string) file_get_contents($err);
            @unlink($out);
            @unlink($err);
            self::assertSame(0, $exit, "Worker failed: {$stderr}");
            $result = json_decode(trim($stdout), true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($result);
            $results[] = $result;
        }

        return $results;
    }

    /**
     * @param list<array{errors: list<string>}> $results
     * @return list<string>
     */
    private function errors(array $results): array
    {
        return array_merge(...array_column($results, 'errors'));
    }

    /** @param list<string> $params */
    private function scalar(string $sql, array $params): int
    {
        return (int) $this->db->query($sql, $params)->fetchColumn();
    }
}
