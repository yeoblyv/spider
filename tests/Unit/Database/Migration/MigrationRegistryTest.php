<?php

declare(strict_types=1);

namespace Tests\Unit\Database\Migration;

use PHPUnit\Framework\TestCase;
use Spider\Database\Migration\MigrationInterface;
use Spider\Database\Migration\MigrationRegistry;

final class MigrationRegistryTest extends TestCase
{
    private const FIXTURES = __DIR__ . '/../../../Fixtures/Database/migrations';

    public function test_it_discovers_migrations_sorted_by_version(): void
    {
        $registry = new MigrationRegistry();
        $registry->addPath(self::FIXTURES);

        $migrations = $registry->all();

        self::assertSame(
            ['2026_01_01_000000_create_widgets_table', '2026_01_02_000000_add_price_to_widgets'],
            array_keys($migrations)
        );
        foreach ($migrations as $migration) {
            self::assertInstanceOf(MigrationInterface::class, $migration);
        }
    }

    public function test_it_merges_migrations_from_multiple_paths(): void
    {
        $other = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-migrations-' . bin2hex(random_bytes(8));
        mkdir($other);
        file_put_contents(
            $other . DIRECTORY_SEPARATOR . '2025_12_31_000000_from_a_plugin.php',
            "<?php\nreturn new class implements \\Spider\\Database\\Migration\\MigrationInterface {"
            . 'public function up(\\Spider\\Database\\DatabaseInterface $db): void {}'
            . 'public function down(\\Spider\\Database\\DatabaseInterface $db): void {}'
            . "};\n"
        );

        $registry = new MigrationRegistry();
        $registry->addPath(self::FIXTURES);
        $registry->addPath($other);

        $versions = array_keys($registry->all());

        self::assertSame(
            ['2025_12_31_000000_from_a_plugin', '2026_01_01_000000_create_widgets_table', '2026_01_02_000000_add_price_to_widgets'],
            $versions
        );

        unlink($other . DIRECTORY_SEPARATOR . '2025_12_31_000000_from_a_plugin.php');
        rmdir($other);
    }

    public function test_it_throws_when_a_file_does_not_return_a_migration(): void
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-bad-migration-' . bin2hex(random_bytes(8));
        mkdir($dir);
        file_put_contents($dir . DIRECTORY_SEPARATOR . '2026_01_01_000000_bad.php', "<?php\nreturn 'not a migration';\n");

        $registry = new MigrationRegistry();
        $registry->addPath($dir);

        try {
            $this->expectException(\RuntimeException::class);
            $registry->all();
        } finally {
            unlink($dir . DIRECTORY_SEPARATOR . '2026_01_01_000000_bad.php');
            rmdir($dir);
        }
    }
}
