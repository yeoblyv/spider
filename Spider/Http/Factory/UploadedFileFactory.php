<?php

declare(strict_types=1);

namespace Spider\Http\Factory;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileFactoryInterface;
use Psr\Http\Message\UploadedFileInterface;
use Spider\Http\Message\UploadedFile;

/**
 * PSR-17 factory for {@see UploadedFile} instances backed by a stream.
 *
 * @since 1.0.0
 */
final class UploadedFileFactory implements UploadedFileFactoryInterface
{
    /**
     * Create an uploaded file over $stream. When $size is null the size is
     * taken from the stream.
     *
     * @throws \InvalidArgumentException When $error is not one of PHP's UPLOAD_ERR_* codes.
     *
     * @since 1.0.0
     */
    public function createUploadedFile(
        StreamInterface $stream,
        ?int $size = null,
        int $error = \UPLOAD_ERR_OK,
        ?string $clientFilename = null,
        ?string $clientMediaType = null,
    ): UploadedFileInterface {
        return new UploadedFile($stream, $size ?? $stream->getSize(), $error, $clientFilename, $clientMediaType);
    }
}
