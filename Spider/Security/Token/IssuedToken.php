<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/**
 * A freshly issued token. `$plaintext` is presented to the client exactly
 * once here — only its HMAC hash is ever persisted (docs/auth-toolkit-spec.md §5).
 */
final readonly class IssuedToken
{
    /** @param list<string> $scopes */
    public function __construct(
        public string $id,
        #[\SensitiveParameter] public string $plaintext,
        public string $family,
        public TokenKind $kind,
        public array $scopes,
        public \DateTimeImmutable $expiresAt,
    ) {
    }
}
