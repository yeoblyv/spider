<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;
use Spider\Http\Factory\ResponseFactory;
use Spider\Http\Factory\ServerRequestFactory;
use Spider\Http\Factory\StreamFactory;
use Spider\Http\Factory\UploadedFileFactory;
use Spider\Http\Factory\UriFactory;

/**
 * The message classes themselves are checked by the PSR-7 integration suite
 * in tests/Contract/Psr7. This checks the PSR-17 factories, and that the
 * suite is pointed at them rather than at another installed implementation.
 */
final class Psr7Test extends TestCase
{
    public function test_the_integration_suite_uses_spiders_factories(): void
    {
        self::assertSame(UriFactory::class, \constant('URI_FACTORY'));
        self::assertSame(StreamFactory::class, \constant('STREAM_FACTORY'));
        self::assertSame(UploadedFileFactory::class, \constant('UPLOADED_FILE_FACTORY'));
    }

    public function test_the_factories_implement_psr17(): void
    {
        self::assertInstanceOf(UriFactoryInterface::class, new UriFactory());
        self::assertInstanceOf(StreamFactoryInterface::class, new StreamFactory());
        self::assertInstanceOf(UploadedFileFactoryInterface::class, new UploadedFileFactory());
        self::assertInstanceOf(ResponseFactoryInterface::class, new ResponseFactory());
        self::assertInstanceOf(ServerRequestFactoryInterface::class, new ServerRequestFactory());
    }
}
