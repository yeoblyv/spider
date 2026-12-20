<?php

declare(strict_types=1);

namespace Spider\Security\Token;

use Psr\Clock\ClockInterface;
use Spider\Observability\Alerting\AlertNotifierInterface;
use Spider\Observability\Alerting\AlertSeverity;
use Spider\Observability\Alerting\NullAlertNotifier;
use Spider\Security\Audit\AuditLoggerInterface;
use Spider\Security\Audit\NullAuditLogger;
use Spider\Security\Auth\Identity;
use Spider\Security\Crypto\CryptoInterface;

final class TokenService implements TokenServiceInterface
{
    private readonly AlertNotifierInterface $alerts;
    private readonly AuditLoggerInterface $audit;

    public function __construct(
        private readonly TokenRepositoryInterface $repository,
        private readonly CryptoInterface $crypto,
        private readonly ClockInterface $clock,
        ?AlertNotifierInterface $alerts = null,
        ?AuditLoggerInterface $audit = null,
    ) {
        $this->alerts = $alerts ?? new NullAlertNotifier();
        $this->audit = $audit ?? new NullAuditLogger();
    }

    public function issue(Identity $who, array $scopes = [], int $ttl = 3600, TokenKind $kind = TokenKind::Access): IssuedToken
    {
        $issued = $this->store((string)$who->id(), null, $kind, array_values($scopes), $ttl);
        $this->auditIssued($who, $issued);

        return $issued;
    }

    public function issuePair(Identity $who, array $scopes = [], int $accessTtl = 900, int $refreshTtl = 1209600): TokenPair
    {
        $subjectId = (string)$who->id();
        $scopes = array_values($scopes);

        // The refresh token starts the family; the access token joins it, so
        // revoking the family on refresh-token reuse reaches both.
        $refresh = $this->store($subjectId, null, TokenKind::Refresh, $scopes, $refreshTtl);
        $access = $this->store($subjectId, $refresh->family, TokenKind::Access, $scopes, $accessTtl);
        $this->auditIssued($who, $refresh);
        $this->auditIssued($who, $access);

        return new TokenPair($access, $refresh);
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
        $this->audit->log('token.revoked', null, "token:{$tokenId}");
    }

    public function revokeFamily(string $family): void
    {
        $this->repository->revokeByFamily($family);
        $this->audit->log('token.family_revoked', null, "token-family:{$family}");
    }

    public function rotate(#[\SensitiveParameter] string $plaintextRefreshToken, int $accessTtl = 900, int $refreshTtl = 1209600): TokenPair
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
        // exactly like a replay and revokes the family. The replacements are
        // stored first, so by the time any replay revokes the family the
        // winner's new tokens already exist and are revoked with it, instead
        // of outliving the detected reuse.
        $refresh = $this->store($record->subjectId, $record->family, TokenKind::Refresh, $record->scopes, $refreshTtl);
        $access = $this->store($record->subjectId, $record->family, TokenKind::Access, $record->scopes, $accessTtl);
        if (!$this->repository->revokeIfActive($record->id)) {
            $this->failOnReuse($record);
        }

        $this->audit->log('token.rotated', null, "token:{$refresh->id}", [
            'replaces' => $record->id,
            'access_id' => $access->id,
            'subject_id' => $record->subjectId,
            'family' => $record->family,
        ]);

        return new TokenPair($access, $refresh);
    }

    public function revokeAllFor(Identity $who): int
    {
        $subjectId = (string)$who->id();
        $count = $this->repository->revokeBySubject($subjectId);
        $this->audit->log('token.subject_revoked', $who, "subject:{$subjectId}", ['count' => $count]);

        return $count;
    }

    public function listFor(Identity $who): array
    {
        $now = $this->clock->now();
        $claims = [];
        foreach ($this->repository->findBySubject((string)$who->id()) as $record) {
            if ($record->revokedAt === null && $record->expiresAt > $now) {
                $claims[] = new TokenClaims($record->id, $record->subjectId, $record->family, $record->kind, $record->scopes, $record->expiresAt);
            }
        }

        return $claims;
    }

    public function purge(\DateTimeImmutable $before): int
    {
        return $this->repository->deleteExpired($before);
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
        $this->audit->log('token.reuse_detected', null, "token:{$record->id}", ['subject_id' => $record->subjectId, 'family' => $record->family]);
        $this->alerts->alert(
            "Refresh token reuse detected for family \"{$record->family}\"",
            AlertSeverity::Critical,
            ['subject_id' => $record->subjectId, 'family' => $record->family]
        );

        throw new TokenReuseException("Refresh token reuse detected for family \"{$record->family}\".");
    }

    /**
     * Persists a new token and returns it with its plaintext. A null $family
     * starts a new family named after the token itself.
     *
     * @param list<string> $scopes
     */
    private function store(string $subjectId, ?string $family, TokenKind $kind, array $scopes, int $ttl): IssuedToken
    {
        $id = $this->newId();
        $family ??= $id;
        $plaintext = $this->newPlaintext();
        $expiresAt = $this->clock->now()->modify("+{$ttl} seconds");

        $this->repository->insert(new TokenRecord(
            id: $id,
            hash: $this->crypto->hmac($plaintext),
            subjectId: $subjectId,
            family: $family,
            kind: $kind,
            scopes: $scopes,
            expiresAt: $expiresAt,
        ));

        return new IssuedToken($id, $plaintext, $family, $kind, $scopes, $expiresAt);
    }

    private function auditIssued(Identity $who, IssuedToken $issued): void
    {
        $this->audit->log('token.issued', $who, "token:{$issued->id}", ['kind' => $issued->kind->value, 'scopes' => $issued->scopes, 'family' => $issued->family]);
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
