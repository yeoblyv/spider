<?php

declare(strict_types=1);

namespace Tests\Integration\Database\Migration;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationException;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Database\Migration\MigrationStatus;
use Spider\Database\Migration\MySqlMigrationLock;
use Tests\Fixtures\Database\TestDatabase;

/** A second migration run is refused while another session holds the lock; skipped unless SPIDER_TEST_MYSQL_HOST is set. */
final class MySqlMigrationLockTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../Fixtures/Database/migrations';
    private const LOCK = "CONCAT('spider_migrations:', SUBSTRING(SHA2(DATABASE(), 256), 1, 40))";

    private DatabaseInterface $db;
    private \PDO $competitor;

    protected function setUp(): void
    {
        if (!TestDatabase::mysqlConfigured()) {
            self::markTestSkipped('Set SPIDER_TEST_MYSQL_HOST to run the MySQL migration lock tests.');
        }
        $this->db = TestDatabase::create();
        $this->competitor = new \PDO(
            sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                (string) getenv('SPIDER_TEST_MYSQL_HOST'),
                (int) (getenv('SPIDER_TEST_MYSQL_PORT') ?: 3306),
                (string) (getenv('SPIDER_TEST_MYSQL_DATABASE') ?: 'spider_test'),
            ),
            (string) (getenv('SPIDER_TEST_MYSQL_USER') ?: 'root'),
            (string) getenv('SPIDER_TEST_MYSQL_PASSWORD'),
            [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION],
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->competitor)) {
            $this->competitor->query('SELECT RELEASE_LOCK(' . self::LOCK . ')');
        }
        if (isset($this->db)) {
            TestDatabase::release($this->db);
        }
    }

    public function test_a_held_lock_refuses_the_run_until_it_is_released(): void
    {
        $acquired = $this->competitor->query('SELECT GET_LOCK(' . self::LOCK . ', 0)')?->fetchColumn();
        self::assertSame(1, (int) $acquired);

        $registry = new MigrationRegistry();
        $registry->addPath(self::FIXTURES);
        $runner = new MigrationRunner($this->db, $registry, new MySqlMigrationLock($this->db, 1));

        $started = microtime(true);
        try {
            $runner->up();
            self::fail('A held migration lock must refuse the run.');
        } catch (MigrationException) {
            self::assertLessThan(5.0, microtime(true) - $started);
        }
        self::assertSame([], $this->db->query("SHOW TABLES LIKE 'widgets'")->fetchAll());

        $this->competitor->query('SELECT RELEASE_LOCK(' . self::LOCK . ')');

        self::assertCount(2, $runner->up());
        self::assertNotContains(MigrationStatus::Pending, $runner->status());
    }
}
