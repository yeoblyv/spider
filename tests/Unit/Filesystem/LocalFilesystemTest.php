<?php

declare(strict_types=1);

namespace Tests\Unit\Filesystem;

use PHPUnit\Framework\TestCase;
use Spider\Filesystem\LocalFilesystem;

final class LocalFilesystemTest extends TestCase
{
    private string $rootDir;

    protected function setUp(): void
    {
        $this->rootDir = sys_get_temp_dir() . '/spider-local-filesystem-test-' . bin2hex(random_bytes(8));
        mkdir($this->rootDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeRecursively($this->rootDir);
    }

    private function removeRecursively(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            is_dir($path) ? $this->removeRecursively($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function test_it_writes_and_reads_a_file(): void
    {
        $fs = new LocalFilesystem($this->rootDir);

        $fs->write('greeting.txt', 'Hello world');

        self::assertSame('Hello world', $fs->read('greeting.txt'));
    }

    public function test_it_creates_nested_directories_as_needed(): void
    {
        $fs = new LocalFilesystem($this->rootDir);

        $fs->write('uploads/2026/photo.jpg', 'binary-data');

        self::assertSame('binary-data', $fs->read('uploads/2026/photo.jpg'));
    }

    public function test_exists_reflects_reality(): void
    {
        $fs = new LocalFilesystem($this->rootDir);

        self::assertFalse($fs->exists('missing.txt'));
        $fs->write('present.txt', 'x');
        self::assertTrue($fs->exists('present.txt'));
    }

    public function test_delete_removes_the_file(): void
    {
        $fs = new LocalFilesystem($this->rootDir);
        $fs->write('temp.txt', 'x');

        $fs->delete('temp.txt');

        self::assertFalse($fs->exists('temp.txt'));
    }

    public function test_deleting_a_missing_file_does_not_throw(): void
    {
        $fs = new LocalFilesystem($this->rootDir);

        $fs->delete('missing.txt');

        $this->expectNotToPerformAssertions();
    }

    public function test_reading_a_missing_file_throws(): void
    {
        $fs = new LocalFilesystem($this->rootDir);

        $this->expectException(\RuntimeException::class);

        $fs->read('missing.txt');
    }

    public function test_url_joins_the_base_url_and_path(): void
    {
        $fs = new LocalFilesystem($this->rootDir, 'https://cdn.example.com/files/');

        self::assertSame('https://cdn.example.com/files/uploads/photo.jpg', $fs->url('uploads/photo.jpg'));
    }

    public function test_a_path_traversal_attempt_is_rejected(): void
    {
        $fs = new LocalFilesystem($this->rootDir);

        $this->expectException(\InvalidArgumentException::class);

        $fs->write('../../etc/passwd', 'pwned');
    }
}
