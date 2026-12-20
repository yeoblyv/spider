<?php

declare(strict_types=1);

namespace Spider\Security\Password;

/**
 * argon2id (memory-hard) hashing with an application-wide pepper applied via
 * HMAC-SHA-256 before hashing (docs/auth-toolkit-spec.md §3, §4).
 *
 * The pepper is supplied by the caller, sourced from the environment or a
 * KMS/HSM — never stored alongside the password table it protects, so a
 * stolen table alone is not crackable at scale.
 */
final class Argon2PasswordHasher implements PasswordHasherInterface
{
    /**
     * @param string $pepper Secret HMAC key, disjoint from the password store.
     * @param array{memory_cost?: int, time_cost?: int, threads?: int} $options Argon2id cost
     *        parameters; unset keys fall back to PHP's PASSWORD_ARGON2ID defaults.
     */
    public function __construct(
        #[\SensitiveParameter]
        private readonly string $pepper,
        private readonly array $options = [],
    ) {
        if ($pepper === '') {
            throw new \InvalidArgumentException('Password pepper must not be empty.');
        }
    }

    public function hash(#[\SensitiveParameter] string $plain): string
    {
        $peppered = $this->peppered($plain);
        $hash = password_hash($peppered, PASSWORD_ARGON2ID, $this->options);
        sodium_memzero($peppered);

        return $hash;
    }

    public function verify(#[\SensitiveParameter] string $plain, string $hash): bool
    {
        $peppered = $this->peppered($plain);
        $result = password_verify($peppered, $hash);
        sodium_memzero($peppered);

        return $result;
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, PASSWORD_ARGON2ID, $this->options);
    }

    public function dummyHash(): string
    {
        $encode = static fn (string $bytes): string => rtrim(base64_encode($bytes), '=');

        // The same layout password_hash() writes; random salt and digest, so
        // verification runs Argon2id in full and then fails.
        return sprintf(
            '$argon2id$v=19$m=%d,t=%d,p=%d$%s$%s',
            $this->options['memory_cost'] ?? PASSWORD_ARGON2_DEFAULT_MEMORY_COST,
            $this->options['time_cost'] ?? PASSWORD_ARGON2_DEFAULT_TIME_COST,
            $this->options['threads'] ?? PASSWORD_ARGON2_DEFAULT_THREADS,
            $encode(random_bytes(16)),
            $encode(random_bytes(32)),
        );
    }

    private function peppered(string $plain): string
    {
        return hash_hmac('sha256', $plain, $this->pepper);
    }
}
