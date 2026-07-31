<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;

final class UploadedFile implements UploadedFileInterface
{
    private ?StreamInterface $stream;
    private ?string $file;
    private bool $moved = false;

    public function __construct(
        StreamInterface|string $streamOrFile,
        private readonly ?int $size,
        private readonly int $error,
        private readonly ?string $clientFilename = null,
        private readonly ?string $clientMediaType = null,
    ) {
        if ($streamOrFile instanceof StreamInterface) {
            $this->stream = $streamOrFile;
            $this->file = null;
        } else {
            $this->file = $streamOrFile;
            $this->stream = null;
        }
    }

    public function getStream(): StreamInterface
    {
        if ($this->moved) {
            throw new \RuntimeException('Cannot retrieve the stream of a file that has already been moved.');
        }
        if ($this->stream !== null) {
            return $this->stream;
        }

        $resource = fopen((string)$this->file, 'rb');
        if ($resource === false) {
            throw new \RuntimeException("Unable to open uploaded file: \"{$this->file}\"");
        }
        return new Stream($resource);
    }

    public function moveTo(string $targetPath): void
    {
        if ($this->moved) {
            throw new \RuntimeException('Uploaded file has already been moved.');
        }
        if ($targetPath === '') {
            throw new \InvalidArgumentException('Target path must not be empty.');
        }

        if ($this->file !== null) {
            // move_uploaded_file() requires the source to have arrived via an
            // actual HTTP upload, which is never true under the CLI SAPI (tests).
            $moved = PHP_SAPI === 'cli'
                ? rename($this->file, $targetPath)
                : move_uploaded_file($this->file, $targetPath);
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

    private function copyStreamTo(string $targetPath): void
    {
        $dest = fopen($targetPath, 'wb');
        if ($dest === false) {
            throw new \RuntimeException("Unable to open target path: \"{$targetPath}\"");
        }

        $source = $this->getStream();
        $source->rewind();
        while (!$source->eof()) {
            fwrite($dest, $source->read(8192));
        }
        fclose($dest);
    }
}
