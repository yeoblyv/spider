<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Factory;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Http\Factory\StreamFactory;

final class StreamFactoryTest extends TestCase
{
    private string $dir;
    private StreamFactory $factory;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-stream-factory-test-' . bin2hex(random_bytes(8));
        mkdir($this->dir);
        $this->factory = new StreamFactory();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    public function test_create_stream_holds_the_content_from_the_start(): void
    {
        $stream = $this->factory->createStream('content');

        self::assertSame(0, $stream->tell());
        self::assertSame('content', $stream->getContents());
    }

    /** @return iterable<string, array{string}> */
    public static function validModes(): iterable
    {
        yield 'read' => ['r'];
        yield 'read binary' => ['rb'];
        yield 'read text' => ['rt'];
        yield 'read and write' => ['r+'];
        yield 'read and write binary' => ['r+b'];
        yield 'binary read and write' => ['rb+'];
        yield 'append' => ['a'];
        yield 'create' => ['c+'];
    }

    #[DataProvider('validModes')]
    public function test_create_stream_from_file_opens_an_existing_file(string $mode): void
    {
        $path = $this->dir . DIRECTORY_SEPARATOR . 'file.txt';
        file_put_contents($path, 'content');

        $stream = $this->factory->createStreamFromFile($path, $mode);

        self::assertTrue($stream->isReadable() || $stream->isWritable());
        $stream->close();
    }

    public function test_create_stream_from_file_reads_the_file(): void
    {
        $path = $this->dir . DIRECTORY_SEPARATOR . 'file.txt';
        file_put_contents($path, 'content');

        $stream = $this->factory->createStreamFromFile($path);

        self::assertSame('content', (string) $stream);
        $stream->close();
    }

    public function test_an_empty_filename_is_a_runtime_error(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->factory->createStreamFromFile('');
    }

    public function test_a_missing_file_is_a_runtime_error_without_a_warning(): void
    {
        $this->expectException(\RuntimeException::class);

        $this->factory->createStreamFromFile($this->dir . DIRECTORY_SEPARATOR . 'missing.txt');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidModes(): iterable
    {
        yield 'empty' => [''];
        yield 'unknown letter' => ['z'];
        yield 'two primary letters' => ['rw'];
        yield 'double plus' => ['r++'];
        yield 'upper case' => ['R'];
        yield 'trailing newline' => ["r\n"];
    }

    #[DataProvider('invalidModes')]
    public function test_an_invalid_mode_is_an_invalid_argument(string $mode): void
    {
        $path = $this->dir . DIRECTORY_SEPARATOR . 'file.txt';
        file_put_contents($path, 'content');

        $this->expectException(\InvalidArgumentException::class);

        $this->factory->createStreamFromFile($path, $mode);
    }

    public function test_create_stream_from_resource_wraps_the_resource(): void
    {
        $resource = fopen('php://memory', 'r+');
        self::assertIsResource($resource);
        fwrite($resource, 'content');

        $stream = $this->factory->createStreamFromResource($resource);

        self::assertSame('content', (string) $stream);
        $stream->close();
    }
}
