<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Factory;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Spider\Http\Factory\StreamFactory;
use Spider\Http\Factory\UploadedFileFactory;
use Spider\Http\Message\UploadedFile;

final class UploadedFileFactoryTest extends TestCase
{
    public function test_it_is_a_psr17_uploaded_file_factory(): void
    {
        self::assertInstanceOf(UploadedFileFactoryInterface::class, new UploadedFileFactory());
    }

    public function test_the_size_defaults_to_the_stream_size(): void
    {
        $file = (new UploadedFileFactory())->createUploadedFile((new StreamFactory())->createStream('content'));

        self::assertInstanceOf(UploadedFile::class, $file);
        self::assertSame(7, $file->getSize());
        self::assertSame(UPLOAD_ERR_OK, $file->getError());
        self::assertNull($file->getClientFilename());
        self::assertNull($file->getClientMediaType());
        self::assertSame('content', (string) $file->getStream());
    }

    public function test_it_passes_the_given_metadata_through(): void
    {
        $stream = (new StreamFactory())->createStream('content');

        $file = (new UploadedFileFactory())->createUploadedFile($stream, 3, UPLOAD_ERR_OK, 'a.txt', 'text/plain');

        self::assertSame(3, $file->getSize());
        self::assertSame('a.txt', $file->getClientFilename());
        self::assertSame('text/plain', $file->getClientMediaType());
        self::assertSame($stream, $file->getStream());
    }

    public function test_a_failed_upload_has_no_stream(): void
    {
        $file = (new UploadedFileFactory())->createUploadedFile((new StreamFactory())->createStream(), 0, UPLOAD_ERR_PARTIAL);

        self::assertSame(UPLOAD_ERR_PARTIAL, $file->getError());
        $this->expectException(\RuntimeException::class);

        $file->getStream();
    }

    public function test_an_unknown_error_code_is_an_invalid_argument(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new UploadedFileFactory())->createUploadedFile((new StreamFactory())->createStream(), 0, 99);
    }
}
