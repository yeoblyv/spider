<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Message;

use PHPUnit\Framework\TestCase;
use Spider\Http\Message\Stream;

final class StreamTest extends TestCase
{
    public function test_from_string_round_trips_content(): void
    {
        $stream = Stream::fromString('hello');

        self::assertSame('hello', (string)$stream);
        self::assertSame(5, $stream->getSize());
    }

    public function test_to_string_rewinds_before_reading(): void
    {
        $stream = Stream::fromString('hello world');
        $stream->seek(6);

        self::assertSame('hello world', (string)$stream);
    }

    public function test_write_and_read(): void
    {
        $stream = Stream::fromString();
        $stream->write('abc');
        $stream->rewind();

        self::assertSame('ab', $stream->read(2));
        self::assertSame('c', $stream->read(10));
    }

    public function test_tell_and_eof(): void
    {
        $stream = Stream::fromString('abc');

        self::assertSame(0, $stream->tell());
        self::assertFalse($stream->eof());
        $stream->getContents();
        self::assertTrue($stream->eof());
    }

    public function test_is_readable_writable_seekable_for_a_memory_stream(): void
    {
        $stream = Stream::fromString('x');

        self::assertTrue($stream->isReadable());
        self::assertTrue($stream->isWritable());
        self::assertTrue($stream->isSeekable());
    }

    public function test_a_read_only_resource_is_not_writable(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'spider-stream-');
        file_put_contents($path, 'data');
        $resource = fopen($path, 'rb');
        self::assertIsResource($resource);

        $stream = new Stream($resource);

        self::assertTrue($stream->isReadable());
        self::assertFalse($stream->isWritable());

        $stream->close();
        @unlink($path);
    }

    public function test_close_detaches_the_resource(): void
    {
        $stream = Stream::fromString('x');
        $stream->close();

        self::assertNull($stream->detach());
        self::assertNull($stream->getSize());
    }

    public function test_reading_after_close_throws(): void
    {
        $stream = Stream::fromString('x');
        $stream->close();

        $this->expectException(\RuntimeException::class);

        $stream->read(1);
    }

    public function test_constructing_from_a_non_resource_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Stream($this->opaque('not a resource'));
    }

    /**
     * Returns $value through a declared-mixed boundary so PHPStan cannot
     * statically narrow it back to its literal type — needed to exercise a
     * runtime type guard without passing a statically-known-wrong argument.
     */
    private function opaque(mixed $value): mixed
    {
        return $value;
    }

    public function test_get_metadata_returns_the_full_array_or_a_single_key(): void
    {
        $stream = Stream::fromString('x');

        self::assertIsArray($stream->getMetadata());
        self::assertSame('php://temp', $stream->getMetadata('uri'));
        self::assertNull($stream->getMetadata('does-not-exist'));
    }
}
