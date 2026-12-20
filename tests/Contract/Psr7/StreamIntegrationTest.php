<?php

declare(strict_types=1);

namespace Tests\Contract\Psr7;

use Http\Psr7Test\StreamIntegrationTest as BaseStreamIntegrationTest;
use Psr\Http\Message\StreamInterface;
use Spider\Http\Factory\StreamFactory;

/**
 * Runs the php-http PSR-7 conformance suite against Spider's Stream.
 *
 * The suite's non-seekable and read-only cases open a remote HTTPS URL. They
 * are overridden here with the same assertions over local resources, so the
 * suite runs offline and does not depend on a third-party server.
 */
final class StreamIntegrationTest extends BaseStreamIntegrationTest
{
    /** @var list<resource> */
    private array $resources = [];

    public function createStream($data): StreamInterface
    {
        if ($data instanceof StreamInterface) {
            return $data;
        }

        $factory = new StreamFactory();

        return is_resource($data) ? $factory->createStreamFromResource($data) : $factory->createStream((string) $data);
    }

    protected function tearDown(): void
    {
        foreach ($this->resources as $resource) {
            if (is_resource($resource)) {
                fclose($resource);
            }
        }
        $this->resources = [];
    }

    public function testIsNotSeekable(): void
    {
        $stream = $this->createStream($this->socket());

        $this->assertFalse($stream->isSeekable());
    }

    public function testIsNotWritable(): void
    {
        $stream = $this->createStream($this->readOnlyFile());

        $this->assertFalse($stream->isWritable());
    }

    public function testIsNotReadable(): void
    {
        // The suite asserts that a read-only, non-seekable stream is still readable.
        $stream = $this->createStream($this->socket());

        $this->assertTrue($stream->isReadable());
    }

    public function testRewindNotSeekable(): void
    {
        $stream = $this->createStream($this->socket());

        $this->expectException(\RuntimeException::class);
        $stream->rewind();
    }

    /**
     * One end of a connected socket pair: readable and not seekable, like
     * a network response body. Windows supports only the INET family here.
     *
     * @return resource
     */
    private function socket()
    {
        $pair = stream_socket_pair(
            PHP_OS_FAMILY === 'Windows' ? STREAM_PF_INET : STREAM_PF_UNIX,
            STREAM_SOCK_STREAM,
            STREAM_IPPROTO_IP,
        );
        if ($pair === false) {
            self::fail('Unable to create a socket pair.');
        }
        array_push($this->resources, ...$pair);

        return $pair[0];
    }

    /** @return resource */
    private function readOnlyFile()
    {
        $resource = fopen(__FILE__, 'r');
        if ($resource === false) {
            self::fail('Unable to open this file for reading.');
        }
        $this->resources[] = $resource;

        return $resource;
    }
}
