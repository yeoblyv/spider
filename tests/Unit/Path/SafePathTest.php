<?php

declare(strict_types=1);

namespace Tests\Unit\Path;

use PHPUnit\Framework\TestCase;
use Spider\Path\SafePath;

final class SafePathTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-safepath-' . bin2hex(random_bytes(8));
        mkdir($this->base . DIRECTORY_SEPARATOR . 'sub', 0777, true);
        file_put_contents($this->base . DIRECTORY_SEPARATOR . 'file.txt', 'ok');
    }

    protected function tearDown(): void
    {
        @unlink($this->base . DIRECTORY_SEPARATOR . 'file.txt');
        @rmdir($this->base . DIRECTORY_SEPARATOR . 'sub');
        @rmdir($this->base);
    }

    public function test_it_resolves_a_path_inside_the_base_directory(): void
    {
        $resolved = SafePath::resolveInside($this->base, '/file.txt');

        self::assertNotNull($resolved);
        self::assertFileExists($resolved);
    }

    public function test_it_resolves_a_non_existent_path_that_would_stay_inside_the_base(): void
    {
        $resolved = SafePath::resolveInside($this->base, '/sub/new.txt');

        self::assertNotNull($resolved);
    }

    /** @dataProvider traversalAttempts */
    public function test_it_rejects_parent_directory_traversal(string $requestPath): void
    {
        self::assertNull(SafePath::resolveInside($this->base, $requestPath));
    }

    /** @return iterable<string, array{0: string}> */
    public static function traversalAttempts(): iterable
    {
        yield 'simple traversal' => ['/../secret.txt'];
        yield 'nested traversal' => ['/sub/../../secret.txt'];
        yield 'trailing traversal segment' => ['/sub/..'];
    }

    public function test_it_rejects_a_null_byte_in_the_request_path(): void
    {
        self::assertNull(SafePath::resolveInside($this->base, "/file.txt\0.png"));
    }

    public function test_url_characters_are_part_of_the_path(): void
    {
        $base = realpath($this->base);

        self::assertSame(
            $base . DIRECTORY_SEPARATOR . 'a?b#c.txt',
            SafePath::resolveInside($this->base, '/a?b#c.txt'),
        );
        self::assertSame(
            $base . DIRECTORY_SEPARATOR . 'sub' . DIRECTORY_SEPARATOR . 'file.txt',
            SafePath::resolveInside($this->base, '//sub/file.txt'),
        );
    }

    public function test_url_like_inputs_never_throw(): void
    {
        self::assertNull(SafePath::resolveInside($this->base, '//:80'));
        self::assertNull(SafePath::resolveInside($this->base, 'http:///x'));
    }
}
