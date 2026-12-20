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

    public function test_a_hash_in_a_name_is_part_of_the_file_name(): void
    {
        $fs = new LocalFilesystem($this->rootDir);
        $fs->write('Invoice #12.pdf', 'a');
        $fs->write('Invoice #13.pdf', 'b');

        self::assertSame('a', $fs->read('Invoice #12.pdf'));
        self::assertSame('b', $fs->read('Invoice #13.pdf'));
    }

    /** @return iterable<string, array{string}> */
    public static function unsupportedNames(): iterable
    {
        yield 'question mark' => ['report?v=2.pdf'];
        yield 'scheme prefix' => ['attacker:victim/avatar.png'];
        yield 'asterisk' => ['a*.txt'];
        yield 'double quote' => ['a".txt'];
        yield 'angle brackets' => ['<a>.txt'];
        yield 'pipe' => ['a|b.txt'];
        yield 'control character' => ["a\tb.txt"];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('unsupportedNames')]
    public function test_unsupported_characters_are_rejected(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported character in storage path.');

        (new LocalFilesystem($this->rootDir))->write($name, 'x');
    }

    public function test_a_scheme_prefix_cannot_redirect_a_write(): void
    {
        $fs = new LocalFilesystem($this->rootDir);
        $fs->write('victim/avatar.png', 'original');

        try {
            $fs->write('attacker:victim/avatar.png', 'replaced');
        } catch (\InvalidArgumentException) {
        }

        self::assertSame('original', $fs->read('victim/avatar.png'));
    }

    public function test_plus_spaces_and_unicode_are_allowed(): void
    {
        $fs = new LocalFilesystem($this->rootDir);
        $fs->write('photos/summer + winter 2026.jpg', 'p');
        $fs->write('docs/отчёт.txt', 'u');

        self::assertSame('p', $fs->read('photos/summer + winter 2026.jpg'));
        self::assertSame('u', $fs->read('docs/отчёт.txt'));
    }

    public function test_a_write_with_options_stores_the_same_bytes(): void
    {
        $fs = new LocalFilesystem($this->rootDir);

        $fs->write('with.bin', "\x00\x01bytes", new \Spider\Filesystem\WriteOptions('image/png', 'max-age=60'));
        $fs->write('without.bin', "\x00\x01bytes");

        self::assertSame($fs->read('without.bin'), $fs->read('with.bin'));
        self::assertSame(['with.bin', 'without.bin'], array_values(array_diff(scandir($this->rootDir) ?: [], ['.', '..'])));
    }
}
