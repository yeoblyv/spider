<?php

declare(strict_types=1);

namespace Spider\Path;

class PathProvider implements PathProviderInterface
{
    /** @var array<string,string> */
    private array $map = [];

    public function setBasePath(string $key, string $path): void
    {
        $path = rtrim($path, DIRECTORY_SEPARATOR);
        if (!is_dir($path)) {
            throw new \InvalidArgumentException("Base path doesn't exist: {$key} => {$path}");
        }
        $this->map[$key] = $path;
    }

    public function getBasePath(string $key): string
    {
        if (!isset($this->map[$key])) {
            throw new \InvalidArgumentException("Base path for key '{$key}' is not set.");
        }
        return $this->map[$key];
    }

    public function getFilePath(string $key, string $fileName): string
    {
        $base = $this->getBasePath($key);
        $rel  = ltrim($fileName, DIRECTORY_SEPARATOR);
        return $base . DIRECTORY_SEPARATOR . $rel;
    }
}
