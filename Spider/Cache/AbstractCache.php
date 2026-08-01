<?php

declare(strict_types=1);

namespace Spider\Cache;

use Psr\SimpleCache\CacheInterface;

/**
 * PSR-16 key validation and the getMultiple()/setMultiple()/deleteMultiple()
 * default implementations built on get()/set()/delete(), shared by every
 * backend so a concrete cache only has to implement the four primitives.
 */
abstract class AbstractCache implements CacheInterface
{
    /** PSR-16 reserves these characters in keys. */
    private const RESERVED = '/[{}()\/\\\\@:]/';

    public function get(string $key, mixed $default = null): mixed
    {
        $this->assertValidKey($key);

        return $this->doGet($key, $default);
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        $this->assertValidKey($key);

        return $this->doSet($key, $value, $this->ttlToSeconds($ttl));
    }

    public function delete(string $key): bool
    {
        $this->assertValidKey($key);

        return $this->doDelete($key);
    }

    abstract public function clear(): bool;

    /** @return iterable<string, mixed> */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$this->assertStringKey($key)] = $this->get($key, $default);
        }

        return $result;
    }

    /** @param iterable<string, mixed> $values */
    public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
    {
        $ok = true;
        foreach ($values as $key => $value) {
            $ok = $this->set($this->assertStringKey($key), $value, $ttl) && $ok;
        }

        return $ok;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $ok = true;
        foreach ($keys as $key) {
            $ok = $this->delete($this->assertStringKey($key)) && $ok;
        }

        return $ok;
    }

    public function has(string $key): bool
    {
        $this->assertValidKey($key);

        return $this->doHas($key);
    }

    abstract protected function doGet(string $key, mixed $default): mixed;

    abstract protected function doSet(string $key, mixed $value, ?int $ttlSeconds): bool;

    abstract protected function doDelete(string $key): bool;

    abstract protected function doHas(string $key): bool;

    private function assertStringKey(mixed $key): string
    {
        if (!is_string($key)) {
            throw new InvalidArgumentException('Cache keys must be strings.');
        }

        return $key;
    }

    private function assertValidKey(string $key): void
    {
        if ($key === '' || preg_match(self::RESERVED, $key) === 1) {
            throw new InvalidArgumentException("Invalid cache key: \"{$key}\"");
        }
    }

    private function ttlToSeconds(\DateInterval|int|null $ttl): ?int
    {
        if ($ttl === null || is_int($ttl)) {
            return $ttl;
        }

        $now = new \DateTimeImmutable();

        return $now->add($ttl)->getTimestamp() - $now->getTimestamp();
    }
}
