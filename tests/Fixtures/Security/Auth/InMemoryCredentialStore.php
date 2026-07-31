<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Auth;

use Spider\Security\Auth\Credential;
use Spider\Security\Auth\CredentialStoreInterface;
use Spider\Security\Auth\Identity;

/** In-memory CredentialStoreInterface for tests, per docs/testing.md §4. */
final class InMemoryCredentialStore implements CredentialStoreInterface
{
    /** @var array<string, Credential> Keyed by login id. */
    private array $byLoginId = [];
    /** @var array<string, Credential> Keyed by identity id. */
    private array $byId = [];
    /** @var array<string, string> Login id => identity id, so upgradeHash() can find the login-id entry too. */
    private array $loginIdById = [];

    public function register(string $loginId, Identity $identity, string $passwordHash): void
    {
        $credential = new Credential($identity, $passwordHash);
        $this->byLoginId[$loginId] = $credential;
        $this->byId[(string)$identity->id()] = $credential;
        $this->loginIdById[(string)$identity->id()] = $loginId;
    }

    public function findByLoginId(string $id): ?Credential
    {
        return $this->byLoginId[$id] ?? null;
    }

    public function findById(int|string $id): ?Identity
    {
        $key = (string)$id;
        return isset($this->byId[$key]) ? $this->byId[$key]->identity : null;
    }

    public function upgradeHash(Identity $identity, string $newHash): void
    {
        $key = (string)$identity->id();
        $credential = new Credential($identity, $newHash);
        $this->byId[$key] = $credential;
        if (isset($this->loginIdById[$key])) {
            $this->byLoginId[$this->loginIdById[$key]] = $credential;
        }
    }
}
