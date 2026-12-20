<?php

declare(strict_types=1);

namespace Spider\Filesystem;

/** A storage abstraction for uploads (roadmap §5) — local disk or an S3-compatible object store behind the same contract. */
interface FilesystemInterface
{
    /**
     * Stores $contents at $path, replacing any existing file.
     *
     * @param WriteOptions|null $options Content metadata, such as the content type; stores that cannot keep it ignore it.
     *
     * @throws \InvalidArgumentException When $path escapes the storage root.
     * @throws \RuntimeException When the write itself fails.
     */
    public function write(string $path, string $contents, ?WriteOptions $options = null): void;

    /** @throws \InvalidArgumentException When $path escapes the storage root. @throws \RuntimeException When $path does not exist or cannot be read. */
    public function read(string $path): string;

    /** @throws \InvalidArgumentException When $path escapes the storage root. */
    public function exists(string $path): bool;

    /** @throws \InvalidArgumentException When $path escapes the storage root. */
    public function delete(string $path): void;

    /** A public URL for $path — not a guarantee the object is actually publicly readable, only how it would be addressed. */
    public function url(string $path): string;
}
