<?php

declare(strict_types=1);

namespace Spider\Filesystem;

use Spider\Path\SafePath;

/**
 * Stores files on local disk, under $rootDir. Every path goes through
 * {@see SafePath::resolveInside()}, the same traversal guard the static file
 * server uses for request paths, since $path here can carry
 * "../../etc/passwd" just as well if it comes from user input (for example an
 * upload's original file name).
 *
 * Paths are file paths, not URLs: '#', '+', spaces and Unicode are kept as
 * written. The characters : * ? " < > | and control characters are rejected
 * on every OS, because Windows cannot store them in a file name; rejecting
 * them everywhere keeps behaviour identical across platforms.
 *
 * @since 1.0.0
 */
final class LocalFilesystem implements FilesystemInterface
{
    public function __construct(
        private readonly string $rootDir,
        private readonly string $baseUrl = '',
    ) {
    }

    /**
     * Local storage keeps only the bytes: $options is accepted for the
     * interface and not stored, since the web server decides the type of a
     * file it serves.
     */
    public function write(string $path, string $contents, ?WriteOptions $options = null): void
    {
        $resolved = $this->resolve($path);

        $dir = dirname($resolved);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException("Could not create directory: \"{$dir}\"");
        }

        if (file_put_contents($resolved, $contents) === false) {
            throw new \RuntimeException("Could not write file: \"{$path}\"");
        }
    }

    public function read(string $path): string
    {
        $resolved = $this->resolve($path);

        $contents = is_file($resolved) ? file_get_contents($resolved) : false;
        if ($contents === false) {
            throw new \RuntimeException("File does not exist or cannot be read: \"{$path}\"");
        }

        return $contents;
    }

    public function exists(string $path): bool
    {
        return is_file($this->resolve($path));
    }

    public function delete(string $path): void
    {
        $resolved = $this->resolve($path);
        if (is_file($resolved)) {
            unlink($resolved);
        }
    }

    public function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . ltrim($path, '/');
    }

    /** @throws \InvalidArgumentException When the path has an unsupported character or escapes the root. */
    private function resolve(string $path): string
    {
        if (preg_match('/[:*?"<>|\x00-\x1F]/', $path) === 1) {
            throw new \InvalidArgumentException('Unsupported character in storage path.');
        }

        $resolved = SafePath::resolveInside($this->rootDir, $path);
        if ($resolved === null) {
            throw new \InvalidArgumentException("Path escapes the storage root: \"{$path}\"");
        }

        return $resolved;
    }
}
