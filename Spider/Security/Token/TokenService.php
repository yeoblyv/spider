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

    public function resolve(string $plaintext): ?TokenClaims
    {
        $record = $this->repository->findByHash($this->crypto->hmac($plaintext));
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

    public function rotate(string $plaintextRefreshToken, int $ttl = 3600): IssuedToken
    {
        $record = $this->repository->findByHash($this->crypto->hmac($plaintextRefreshToken));
        if ($record === null) {
            throw new \RuntimeException('Invalid refresh token.');
        }
        if ($record->kind !== TokenKind::Refresh) {
            throw new \RuntimeException('Only refresh tokens can be rotated.');
        }
        if ($record->revokedAt !== null) {
            // A single-use refresh token being presented a second time means
            // a copy of it exists somewhere it shouldn't — fail closed for
            // the whole family, not just this request.
            $this->repository->revokeByFamily($record->family);
            $this->alerts->alert(
                "Refresh token reuse detected for family \"{$record->family}\"",
                AlertSeverity::Critical,
                ['subject_id' => $record->subjectId, 'family' => $record->family]
            );
            throw new TokenReuseException("Refresh token reuse detected for family \"{$record->family}\".");
        }
        if ($record->expiresAt <= $this->clock->now()) {
            throw new \RuntimeException('Refresh token has expired.');
        }

        $this->repository->revokeById($record->id);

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

    private function newId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** >= 256 bits of entropy, URL-safe, shown to the client exactly once. */
    private function newPlaintext(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
