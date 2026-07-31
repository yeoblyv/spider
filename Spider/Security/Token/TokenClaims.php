<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/** The claims a valid, resolved token carries. Never includes the plaintext or hash. */
final readonly class TokenClaims
{
    /** @param list<string> $scopes */
    public function __construct(
        public string $id,
        public string $subjectId,
        public string $family,
        public TokenKind $kind,
        public array $scopes,
        public \DateTimeImmutable $expiresAt,
    ) {
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes, true);
    }
}
