<?php

declare(strict_types=1);

namespace Spider\Security\Token;

use Psr\Clock\ClockInterface;
use Spider\Observability\Alerting\AlertNotifierInterface;
use Spider\Observability\Alerting\AlertSeverity;
use Spider\Observability\Alerting\NullAlertNotifier;
use Spider\Security\Auth\Identity;
use Spider\Security\Crypto\CryptoInterface;

final class TokenService implements TokenServiceInterface
{
    private readonly AlertNotifierInterface $alerts;

    public function __construct(
        private readonly TokenRepositoryInterface $repository,
        private readonly CryptoInterface $crypto,
        private readonly ClockInterface $clock,
        ?AlertNotifierInterface $alerts = null,
    ) {
        $this->alerts = $alerts ?? new NullAlertNotifier();
    }

    public function issue(Identity $who, array $scopes = [], int $ttl = 3600, TokenKind $kind = TokenKind::Access): IssuedToken
    {
        $id = $this->newId();
        $plaintext = $this->newPlaintext();
        $expiresAt = $this->clock->now()->modify("+{$ttl} seconds");
        $scopes = array_values($scopes);

        $this->repository->insert(new TokenRecord(
            id: $id,
            hash: $this->crypto->hmac($plaintext),
            subjectId: (string)$who->id(),
            family: $id,
            kind: $kind,
            scopes: $scopes,
            expiresAt: $expiresAt,
        ));

        return new IssuedToken($id, $plaintext, $id, $kind, $scopes, $expiresAt);
    }

    public function resolve(#[\SensitiveParameter] string $plaintext): ?TokenClaims
    {
        $record = $this->findByPlaintext($plaintext);
        if ($record === null || $record->revokedAt !== null || $record->expiresAt <= $this->clock->now()) {
            return null;
        }

        return new TokenClaims($record->id, $record->subjectId, $record->family, $record->kind, $record->scopes, $record->expiresAt);
    }

    public function revoke(string $tokenId): void
    {
        $this->repository->revokeById($tokenId);
    }

    public function revokeFamily(string $family): void
    {
        $this->repository->revokeByFamily($family);
    }

    public function rotate(#[\SensitiveParameter] string $plaintextRefreshToken, int $ttl = 3600): IssuedToken
    {
        $record = $this->findByPlaintext($plaintextRefreshToken);
        if ($record === null) {
            throw new InvalidTokenException('Invalid refresh token.');
        }
        if ($record->kind !== TokenKind::Refresh) {
            throw new InvalidTokenException('Only refresh tokens can be rotated.');
        }
        if ($record->revokedAt !== null) {
            $this->failOnReuse($record);
        }
        if ($record->expiresAt <= $this->clock->now()) {
            throw new ExpiredTokenException('Refresh token has expired.');
        }

        // Consuming the presented token is the atomic step: of two parallel
        // rotations of one token, only one revokes it. The other is handled
        // exactly like a replay.
        if (!$this->repository->revokeIfActive($record->id)) {
            $this->failOnReuse($record);
        }

        $id = $this->newId();
        $plaintext = $this->newPlaintext();
        $expiresAt = $this->clock->now()->modify("+{$ttl} seconds");

        $this->repository->insert(new TokenRecord(
            id: $id,
            hash: $this->crypto->hmac($plaintext),
            subjectId: $record->subjectId,
            family: $record->family,
            kind: TokenKind::Refresh,
            scopes: $record->scopes,
            expiresAt: $expiresAt,
        ));

        return new IssuedToken($id, $plaintext, $record->family, TokenKind::Refresh, $record->scopes, $expiresAt);
    }

    /**
     * A single-use refresh token presented a second time means a copy exists
     * somewhere it should not, so the whole family is revoked, not just this
     * request.
     *
     * @throws TokenReuseException Always.
     */
    private function failOnReuse(TokenRecord $record): never
    {
        $this->repository->revokeByFamily($record->family);
        $this->alerts->alert(
            "Refresh token reuse detected for family \"{$record->family}\"",
            AlertSeverity::Critical,
            ['subject_id' => $record->subjectId, 'family' => $record->family]
        );

        throw new TokenReuseException("Refresh token reuse detected for family \"{$record->family}\".");
    }

    private function newId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** >= 256 bits of entropy, URL-safe, shown to the client exactly once. */
    private function newPlaintext(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    /**
     * Looks the token up under every key in the ring, current key first, so
     * tokens issued before a key rotation keep working while their key is
     * still configured. The common case costs one lookup.
     */
    private function findByPlaintext(#[\SensitiveParameter] string $plaintext): ?TokenRecord
    {
        foreach ($this->crypto->hmacCandidates($plaintext) as $hash) {
            $record = $this->repository->findByHash($hash);
            if ($record !== null) {
                return $record;
            }
        }

        return null;
    }
}
