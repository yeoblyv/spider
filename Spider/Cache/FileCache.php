<?php

declare(strict_types=1);

namespace Spider\Cache;

use Psr\Clock\ClockInterface;

/**
 * File-backed cache: one file per key under $directory, so entries persist
 * across requests — the shape PHP-FPM's shared-nothing model (ADR-0001)
 * needs for anything that must survive between requests without a database
 * round-trip (route/config caching; see Spider\Http\Cache and Spider\Config\Cache).
 *
 * Entries are PHP-serialized by Spider itself, read back only from this
 * process-owned directory — never from user input — so this is not the
 * "unserialize() untrusted data" hazard the security spec (§II.3) warns
 * about; it is the same trust boundary as a session file.
 */
final class FileCache extends AbstractCache
{
    public function __construct(
        private readonly string $directory,
        private readonly ClockInterface $clock,
    ) {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0755, true) && !is_dir($this->directory)) {
            throw new \RuntimeException("Cache directory could not be created: \"{$this->directory}\"");
        }
    }

    public function clear(): bool
    {
        $ok = true;
        foreach (glob($this->directory . '/*.cache') ?: [] as $file) {
            $ok = unlink($file) && $ok;
        }

        return $ok;
    }

    protected function doGet(string $key, mixed $default): mixed
    {
        $entry = $this->read($key);

        return $entry === null ? $default : $entry['value'];
    }

    protected function doSet(string $key, mixed $value, ?int $ttlSeconds): bool
    {
        $expiresAt = $ttlSeconds !== null ? $this->clock->now()->getTimestamp() + $ttlSeconds : null;
        $payload = serialize(['value' => $value, 'expiresAt' => $expiresAt]);

        return file_put_contents($this->path($key), $payload, LOCK_EX) !== false;
    }

    protected function doDelete(string $key): bool
    {
        $path = $this->path($key);

        return !is_file($path) || unlink($path);
    }

    protected function doHas(string $key): bool
    {
        return $this->read($key) !== null;
    }

    /** @return array{value: mixed, expiresAt: int|null}|null */
    private function read(string $key): ?array
    {
        $path = $this->path($key);
        if (!is_file($path)) {
            return null;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            return null;
        }

        $entry = @unserialize($raw);
        if (!is_array($entry) || !array_key_exists('value', $entry) || !array_key_exists('expiresAt', $entry)) {
            return null;
        }

        /** @var int|null $expiresAt */
        $expiresAt = $entry['expiresAt'];
        if ($expiresAt !== null && $expiresAt <= $this->clock->now()->getTimestamp()) {
            unlink($path);

            return null;
        }

        /** @var array{value: mixed, expiresAt: int|null} $entry */
        return $entry;
    }

    private function path(string $key): string
    {
        return $this->directory . '/' . hash('sha256', $key) . '.cache';
    }
}
