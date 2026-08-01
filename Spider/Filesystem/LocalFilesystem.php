<?php

declare(strict_types=1);

namespace Spider\Filesystem;

use Spider\Path\SafePath;

/** Stores files on local disk, under $rootDir. Every path goes through {@see SafePath::resolveInside()} — the same traversal guard the static file server uses for request paths — since $path here is just as capable of carrying "../../etc/passwd" if it originates from user input (e.g. an upload's original filename). */
final class LocalFilesystem implements FilesystemInterface
{
    public function __construct(
        private readonly string $rootDir,
        private readonly string $baseUrl = '',
    ) {
    }

    public function write(string $path, string $contents): void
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

    private function resolve(string $path): string
    {
        $resolved = SafePath::resolveInside($this->rootDir, $path);
        if ($resolved === null) {
            throw new \InvalidArgumentException("Path escapes the storage root: \"{$path}\"");
        }

        return $resolved;
    }
}
