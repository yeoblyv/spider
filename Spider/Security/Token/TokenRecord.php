<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/** Storage-layer representation of a token — the boundary between {@see TokenService} and {@see TokenRepositoryInterface}. Never leaves the service as-is (compare {@see TokenClaims}). */
final readonly class TokenRecord
{
    /** @param list<string> $scopes */
    public function __construct(
        public string $id,
        public string $hash,
        public string $subjectId,
        public string $family,
        public TokenKind $kind,
        public array $scopes,
        public \DateTimeImmutable $expiresAt,
        public ?\DateTimeImmutable $revokedAt = null,
    ) {
    }
}
