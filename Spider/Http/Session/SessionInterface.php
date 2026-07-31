<?php

declare(strict_types=1);

namespace Spider\Http\Session;

interface SessionInterface
{
    public function start(): void;

    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    public function has(string $key): bool;

    /** Rotates the session ID in place, without losing its data — fixation prevention and post-privilege-change rotation. */
    public function regenerate(bool $deleteOldSession = true): void;

    /** Clears session data and destroys the underlying store. */
    public function destroy(): void;
}
