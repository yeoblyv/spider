<?php

declare(strict_types=1);

namespace Spider\Security;

interface AuthInterface
{
    /** Whether the current user is authenticated. */
    public function check(): bool;

    /** Mark the given user as authenticated. */
    public function login(mixed $userId): void;

    /** Clear the authenticated state. */
    public function logout(): void;

    /** The current user identifier, or null when unauthenticated. */
    public function id(): mixed;
}
