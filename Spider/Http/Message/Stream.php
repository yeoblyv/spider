<?php

declare(strict_types=1);

namespace Spider\Http\Message;

use Psr\Http\Message\StreamInterface;

/**
 * PSR-7 stream wrapping a PHP stream resource.
 *
 * Readable/writable/seekable are derived once from the resource's mode at
 * construction (the same approach every PSR-7 reference implementation
 * takes), rather than probed on every call.
 */
final class Stream implements StreamInterface
{
    /** @var resource|null */
    private $resource;
    private bool $readable;
    private bool $writable;
    private bool $seekable;
    private ?int $size = null;

    /** @param resource $resource */
    public function __construct($resource)
    {
        if (!is_resource($resource) || get_resource_type($resource) !== 'stream') {
            throw new \InvalidArgumentException('Stream must be constructed with a PHP stream resource.');
        }

        $this->resource = $resource;

        $meta = stream_get_meta_data($resource);
        $mode = $meta['mode'];
        $this->readable = (bool)preg_match('/[r+]/', $mode);
        $this->writable = (bool)preg_match('/[waxc+]/', $mode);
        $this->seekable = $meta['seekable'];
    }

    /** Build a stream from an in-memory string, without touching the filesystem. */
    public static function fromString(string $content = ''): self
    {
        $resource = fopen('php://temp', 'r+b');
        if ($resource === false) {
            throw new \RuntimeException('Unable to open php://temp.');
        }

        $stream = new self($resource);
        if ($content !== '') {
            $stream->write($content);
            $stream->rewind();
        }
        return $stream;
    }

    public function __toString(): string
    {
        try {
            if ($this->seekable) {
                $this->rewind();
            }
            return $this->getContents();
        } catch (\Throwable) {
            // __toString() MUST NOT throw (PSR-7 contract).
            return '';
        }
    }

    public function close(): void
    {
        $resource = $this->resource;
        $this->detach();
        if (is_resource($resource)) {
            fclose($resource);
        }
    }

    public function detach()
    {
        $resource = $this->resource;
        $this->resource = null;
        $this->size = null;
        $this->readable = false;
        $this->writable = false;
        $this->seekable = false;
        return $resource;
    }

    public function getSize(): ?int
    {
        if ($this->resource === null) {
            return null;
        }
        if ($this->size !== null) {
            return $this->size;
        }

        $stats = fstat($this->resource);
        if ($stats !== false && isset($stats['size'])) {
            $this->size = $stats['size'];
        }
        return $this->size;
    }

    public function tell(): int
    {
        $this->assertAttached();

        $position = ftell($this->resource);
        if ($position === false) {
            throw new \RuntimeException('Unable to determine stream position.');
        }
        return $position;
    }

    public function eof(): bool
    {
        $this->assertAttached();
        return feof($this->resource);
    }

    public function isSeekable(): bool
    {
        return $this->seekable;
    }

    public function seek(int $offset, int $whence = SEEK_SET): void
    {
        $this->assertAttached();
        if (!$this->seekable) {
            throw new \RuntimeException('Stream is not seekable.');
        }
        if (fseek($this->resource, $offset, $whence) === -1) {
            throw new \RuntimeException('Unable to seek in stream.');
        }
    }

    public function rewind(): void
    {
        $this->seek(0);
    }

    public function isWritable(): bool
    {
        return $this->writable;
    }

    public function write(string $string): int
    {
        $this->assertAttached();
        if (!$this->writable) {
            throw new \RuntimeException('Stream is not writable.');
        }

        $written = fwrite($this->resource, $string);
        if ($written === false) {
            throw new \RuntimeException('Unable to write to stream.');
        }
        $this->size = null;
        return $written;
    }

    public function isReadable(): bool
    {
        return $this->readable;
    }

    public function read(int $length): string
    {
        $this->assertAttached();
        if (!$this->readable) {
            throw new \RuntimeException('Stream is not readable.');
        }
        if ($length < 0) {
            throw new \InvalidArgumentException('Length must be >= 0.');
        }
        if ($length === 0) {
            return '';
        }

        $data = fread($this->resource, $length);
        if ($data === false) {
            throw new \RuntimeException('Unable to read from stream.');
        }
        return $data;
    }

    public function getContents(): string
    {
        $this->assertAttached();
        if (!$this->readable) {
            throw new \RuntimeException('Stream is not readable.');
        }

        $contents = stream_get_contents($this->resource);
        if ($contents === false) {
            throw new \RuntimeException('Unable to read stream contents.');
        }
        return $contents;
    }

    /** @return ($key is null ? array<string, mixed> : mixed) */
    public function getMetadata(?string $key = null): mixed
    {
        if ($this->resource === null) {
            return $key === null ? [] : null;
        }

        $meta = stream_get_meta_data($this->resource);
        if ($key === null) {
            return $meta;
        }
        return $meta[$key] ?? null;
    }

    /** @phpstan-assert !null $this->resource */
    private function assertAttached(): void
    {
        if ($this->resource === null) {
            throw new \RuntimeException('Stream is detached.');
        }
    }
}
