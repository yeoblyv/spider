<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;

/**
 * PSR-7 uploaded file, backed either by the temporary file PHP wrote for an
 * upload or by a stream. A file whose upload failed (an error other than
 * UPLOAD_ERR_OK) has no content: its stream cannot be read and it cannot be
 * moved.
 */
final class UploadedFile implements UploadedFileInterface
{
    private const UPLOAD_ERRORS = [
        UPLOAD_ERR_OK,
        UPLOAD_ERR_INI_SIZE,
        UPLOAD_ERR_FORM_SIZE,
        UPLOAD_ERR_PARTIAL,
        UPLOAD_ERR_NO_FILE,
        UPLOAD_ERR_NO_TMP_DIR,
        UPLOAD_ERR_CANT_WRITE,
        UPLOAD_ERR_EXTENSION,
    ];

    private ?StreamInterface $stream;
    private ?string $file;
    private bool $moved = false;

    /**
     * @param StreamInterface|string $streamOrFile The content, or the path of the uploaded temporary file.
     *
     * @throws \InvalidArgumentException When $error is not one of PHP's UPLOAD_ERR_* codes.
     */
    public function __construct(
        StreamInterface|string $streamOrFile,
        private readonly ?int $size,
        private readonly int $error,
        private readonly ?string $clientFilename = null,
        private readonly ?string $clientMediaType = null,
    ) {
        if (!in_array($error, self::UPLOAD_ERRORS, true)) {
            throw new \InvalidArgumentException("Invalid upload error code: {$error}.");
        }

        if ($streamOrFile instanceof StreamInterface) {
            $this->stream = $streamOrFile;
            $this->file = null;
        } else {
            $this->file = $streamOrFile;
            $this->stream = null;
        }
    }

    /**
     * @throws \RuntimeException When the upload failed, the file was already moved, or the
     *                           temporary file cannot be opened.
     */
    public function getStream(): StreamInterface
    {
        if ($this->error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Cannot retrieve stream due to upload error');
        }
        if ($this->moved) {
            throw new \RuntimeException('Cannot retrieve the stream of a file that has already been moved.');
        }
        if ($this->stream !== null) {
            return $this->stream;
        }

        $resource = $this->file !== null && $this->file !== '' ? @fopen($this->file, 'rb') : false;
        if ($resource === false) {
            throw new \RuntimeException('Unable to open the uploaded file.');
        }
        return new Stream($resource);
    }

    /**
     * @throws \InvalidArgumentException When $targetPath is empty.
     * @throws \RuntimeException         When the upload failed, the file was already moved, or the
     *                                   file cannot be written to $targetPath.
     */
    public function moveTo(string $targetPath): void
    {
        if ($this->error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Cannot move uploaded file due to upload error');
        }
        if ($this->moved) {
            throw new \RuntimeException('Uploaded file has already been moved.');
        }
        if ($targetPath === '') {
            throw new \InvalidArgumentException('Target path must not be empty.');
        }

        if ($this->file !== null) {
            if ($this->file === '') {
                throw new \RuntimeException('Uploaded file has no temporary path.');
            }
            // move_uploaded_file() requires the source to have arrived via an
            // actual HTTP upload, which is never true under the CLI SAPI (tests).
            $moved = PHP_SAPI === 'cli'
                ? @rename($this->file, $targetPath)
                : @move_uploaded_file($this->file, $targetPath);
            if (!$moved) {
                throw new \RuntimeException("Unable to move uploaded file to \"{$targetPath}\".");
            }
        } else {
            $this->copyStreamTo($targetPath);
        }

        $this->moved = true;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getError(): int
    {
        return $this->error;
    }

    public function getClientFilename(): ?string
    {
        return $this->clientFilename;
    }

    public function getClientMediaType(): ?string
    {
        return $this->clientMediaType;
    }

    /** @throws \RuntimeException */
    private function copyStreamTo(string $targetPath): void
    {
        $source = $this->getStream();
        $dest = @fopen($targetPath, 'wb');
        if ($dest === false) {
            throw new \RuntimeException("Unable to open target path: \"{$targetPath}\"");
        }

        try {
            if ($source->isSeekable()) {
                $source->rewind();
            }
            while (!$source->eof()) {
                if (@fwrite($dest, $source->read(8192)) === false) {
                    throw new \RuntimeException("Unable to write to target path: \"{$targetPath}\"");
                }
            }
        } finally {
            fclose($dest);
        }
    }
}
