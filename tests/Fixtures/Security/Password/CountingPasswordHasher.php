<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Password;

use Spider\Security\Password\Argon2PasswordHasher;
use Spider\Security\Password\PasswordHasherInterface;

/** A fast Argon2id hasher that counts hash() and verify() calls. */
final class CountingPasswordHasher implements PasswordHasherInterface
{
    public int $hashes = 0;
    public int $verifications = 0;
    private readonly Argon2PasswordHasher $inner;

    public function __construct()
    {
        $this->inner = new Argon2PasswordHasher('pepper', ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1]);
    }

    public function hash(#[\SensitiveParameter] string $plain): string
    {
        $this->hashes++;

        return $this->inner->hash($plain);
    }

    public function verify(#[\SensitiveParameter] string $plain, string $hash): bool
    {
        $this->verifications++;

        return $this->inner->verify($plain, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return $this->inner->needsRehash($hash);
    }

    public function dummyHash(): string
    {
        return $this->inner->dummyHash();
    }
}
