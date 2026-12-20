<?php

declare(strict_types=1);

namespace Tests\Unit\Database\Seeding;

use PHPUnit\Framework\TestCase;
use Spider\Database\Seeding\SeederInterface;
use Spider\Database\Seeding\SeederRegistry;

final class SeederRegistryTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/spider-seeders-' . bin2hex(random_bytes(6));
        mkdir($this->dir, 0755, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    public function test_add_path_discovers_files_in_filename_order_after_added_seeders(): void
    {
        $seeder = <<<'PHP'
<?php
return new class () implements \Spider\Database\Seeding\SeederInterface {
    public function run(\Spider\Database\DatabaseInterface $db): void {}
};
PHP;
        file_put_contents($this->dir . '/002.php', $seeder);
        file_put_contents($this->dir . '/001.php', $seeder);
        $registry = new SeederRegistry();
        $first = new class () implements SeederInterface {
            public function run(\Spider\Database\DatabaseInterface $db): void
            {
            }
        };
        $registry->add($first);
        $registry->addPath($this->dir);

        $all = $registry->all();

        self::assertCount(3, $all);
        self::assertSame($first, $all[0]);
    }

    public function test_a_file_that_returns_the_wrong_type_names_the_file(): void
    {
        $file = $this->dir . DIRECTORY_SEPARATOR . 'bad.php';
        file_put_contents($file, '<?php return 42;');
        $registry = new SeederRegistry();
        $registry->addPath($this->dir);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($file);
        $registry->all();
    }
}
