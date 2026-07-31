<?php

declare(strict_types=1);

namespace Tests\Integration\Database\Migration;

use PHPUnit\Framework\TestCase;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Database\Migration\MigrationStatus;
use Tests\Fixtures\Database\SqliteDatabase;

final class MigrationRunnerTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../Fixtures/Database/migrations';

    private SqliteDatabase $db;
    private MigrationRunner $runner;

    protected function setUp(): void
    {
        $this->db = new SqliteDatabase();
        $registry = new MigrationRegistry();
        $registry->addPath(self::FIXTURES);
        $this->runner = new MigrationRunner($this->db, $registry);
    }

    public function test_status_reports_every_migration_pending_before_running_up(): void
    {
        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Pending,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Pending,
            ],
            $this->runner->status()
        );
    }

    public function test_up_applies_every_pending_migration_in_order(): void
    {
        $this->runner->up();

        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Applied,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Applied,
            ],
            $this->runner->status()
        );

        // Both the table and the second migration's column must exist.
        $this->db->query("INSERT INTO widgets (name, price) VALUES ('a', 5)");
        $row = $this->db->query('SELECT * FROM widgets')->fetch();
        self::assertSame('a', $row['name']);
        self::assertSame(5, $row['price']);
    }

    public function test_up_is_idempotent(): void
    {
        $this->runner->up();
        $this->runner->up();

        $count = $this->db->query('SELECT COUNT(*) AS c FROM migrations')->fetch();
        self::assertSame(2, (int)$count['c']);
    }

    public function test_down_rolls_back_only_the_most_recent_migration(): void
    {
        $this->runner->up();

        $this->runner->down();

        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Applied,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Pending,
            ],
            $this->runner->status()
        );

        // The price column must be gone; the table itself must remain.
        $this->db->query("INSERT INTO widgets (name) VALUES ('a')");
        $row = $this->db->query('SELECT * FROM widgets')->fetch();
        self::assertArrayNotHasKey('price', $row);
    }

    public function test_down_on_a_clean_database_is_a_no_op(): void
    {
        $this->runner->down();

        self::assertSame(
            [
                '2026_01_01_000000_create_widgets_table' => MigrationStatus::Pending,
                '2026_01_02_000000_add_price_to_widgets' => MigrationStatus::Pending,
            ],
            $this->runner->status()
        );
    }

    public function test_a_failing_migration_is_rolled_back_and_not_recorded_as_applied(): void
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-failing-migration-' . bin2hex(random_bytes(8));
        mkdir($dir);
        file_put_contents(
            $dir . DIRECTORY_SEPARATOR . '2026_02_01_000000_fails.php',
            "<?php\nreturn new class implements \\Spider\\Database\\Migration\\MigrationInterface {"
            . "public function up(\\Spider\\Database\\DatabaseInterface \$db): void { \$db->query('SELECT * FROM this_table_does_not_exist'); }"
            . 'public function down(\\Spider\\Database\\DatabaseInterface $db): void {}'
            . "};\n"
        );

        $registry = new MigrationRegistry();
        $registry->addPath($dir);
        $runner = new MigrationRunner($this->db, $registry);

        try {
            $this->expectException(\RuntimeException::class);
            $runner->up();
        } finally {
            self::assertSame(
                ['2026_02_01_000000_fails' => MigrationStatus::Pending],
                $runner->status()
            );
            unlink($dir . DIRECTORY_SEPARATOR . '2026_02_01_000000_fails.php');
            rmdir($dir);
        }
    }
}
