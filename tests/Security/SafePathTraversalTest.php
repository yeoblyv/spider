<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Path\SafePath;

/**
 * Regression suite for {@see SafePath}: every resolved path must stay inside
 * the given base directory, and no traversal or byte-smuggling technique may
 * defeat that guarantee.
 */
final class SafePathTraversalTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        $this->base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-security-safepath-' . bin2hex(random_bytes(8));
        mkdir($this->base, 0777, true);
        file_put_contents($this->base . DIRECTORY_SEPARATOR . 'public.txt', 'ok');
    }

    protected function tearDown(): void
    {
        @unlink($this->base . DIRECTORY_SEPARATOR . 'public.txt');
        @rmdir($this->base);
    }

    /**
     * Regression test: parse_url() rewrites an embedded null byte to '_'
     * before SafePath's own guard ran, which made the guard unreachable and
     * let a null-byte-smuggled request resolve successfully. Fixed by
     * checking the raw request path before it passes through parse_url().
     */
    public function test_null_byte_in_request_path_is_rejected(): void
    {
        self::assertNull(SafePath::resolveInside($this->base, "/public.txt\0.png"));
    }

    /** @dataProvider traversalPayloads */
    public function test_traversal_payload_never_escapes_the_base_directory(string $payload): void
    {
        self::assertNull(SafePath::resolveInside($this->base, $payload));
    }

    /** @return iterable<string, array{0: string}> */
    public static function traversalPayloads(): iterable
    {
        yield 'parent segment' => ['/../outside.txt'];
        yield 'nested parent segment' => ['/a/../../outside.txt'];
        yield 'trailing parent segment' => ['/a/..'];
        yield 'backslash-encoded parent segment' => ['/a\\..\\outside.txt'];
    }

    /** @return iterable<string, array{string}> */
    public static function colonPaths(): iterable
    {
        yield 'colon in segment' => ['/time/12:30'];
        yield 'port-like suffix' => ['/a:65536'];
        yield 'scheme-like prefix' => ['http:///x'];
        yield 'host-like authority' => ['//:80'];
        yield 'alternate data stream' => ['/public.txt::$DATA'];
        yield 'scheme then traversal' => ['a:../x'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('colonPaths')]
    public function test_paths_with_a_colon_are_rejected_without_error(string $path): void
    {
        self::assertNull(SafePath::resolveInside($this->base, $path));
    }

    public function test_leading_slashes_do_not_turn_a_segment_into_a_host(): void
    {
        $resolved = SafePath::resolveInside($this->base, '//evil/../public.txt');

        self::assertNull($resolved, 'A traversal segment after a leading double slash must still be rejected.');
        self::assertSame(
            realpath($this->base) . DIRECTORY_SEPARATOR . 'x',
            SafePath::resolveInside($this->base, '///x'),
        );
    }
}
