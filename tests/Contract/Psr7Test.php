<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Http\Message\UriInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Stream;
use Spider\Http\Message\UploadedFile;
use Spider\Http\Message\Uri;

/** Verifies Spider's message classes implement the PSR-7 interfaces they claim to. */
final class Psr7Test extends TestCase
{
    public function test_stream_implements_the_psr7_interface(): void
    {
        self::assertInstanceOf(StreamInterface::class, Stream::fromString());
    }

    public function test_uri_implements_the_psr7_interface(): void
    {
        self::assertInstanceOf(UriInterface::class, new Uri());
    }

    public function test_response_implements_the_psr7_interface(): void
    {
        self::assertInstanceOf(ResponseInterface::class, new Response());
    }

    public function test_server_request_implements_the_psr7_interface(): void
    {
        self::assertInstanceOf(ServerRequestInterface::class, new ServerRequest('GET', new Uri('/')));
    }

    public function test_uploaded_file_implements_the_psr7_interface(): void
    {
        self::assertInstanceOf(UploadedFileInterface::class, new UploadedFile(Stream::fromString(), null, UPLOAD_ERR_OK));
    }
}
