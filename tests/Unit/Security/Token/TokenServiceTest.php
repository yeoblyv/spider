<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Token;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Alerting\AlertNotifierInterface;
use Spider\Observability\Alerting\AlertSeverity;
use Spider\Security\Crypto\Crypto;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Token\ExpiredTokenException;
use Spider\Security\Token\InvalidTokenException;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenRecord;
use Spider\Security\Token\TokenRepositoryInterface;
use Spider\Security\Token\TokenReuseException;
use Spider\Security\Token\TokenService;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Observability\Alerting\SpyAlertNotifier;
use Tests\Fixtures\Security\Audit\InMemoryAuditLogger;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Token\InMemoryTokenRepository;

final class TokenServiceTest extends TestCase
{
    private InMemoryTokenRepository $repository;
    private Crypto $crypto;

    protected function setUp(): void
    {
        $this->repository = new InMemoryTokenRepository();
        $this->crypto = new Crypto(new KeyRing([1 => str_repeat('k', 32)], 1));
    }

    private function service(?\DateTimeImmutable $now = null, ?AlertNotifierInterface $alerts = null): TokenService
    {
        return new TokenService($this->repository, $this->crypto, new FixedClock($now), $alerts);
    }

    public function test_a_freshly_issued_token_resolves_to_matching_claims(): void
    {
        $issued = $this->service()->issue(new TestIdentity('42'), scopes: ['posts:write']);

        $claims = $this->service()->resolve($issued->plaintext);

        self::assertNotNull($claims);
        self::assertSame('42', $claims->subjectId);
        self::assertSame(['posts:write'], $claims->scopes);
        self::assertSame(TokenKind::Access, $claims->kind);
    }

    public function test_the_plaintext_has_at_least_256_bits_of_entropy(): void
    {
        $issued = $this->service()->issue(new TestIdentity());

        $decoded = base64_decode(strtr($issued->plaintext, '-_', '+/'), true);

        self::assertNotFalse($decoded);
        self::assertGreaterThanOrEqual(32, strlen($decoded));
    }

    public function test_a_bogus_token_does_not_resolve(): void
    {
        self::assertNull($this->service()->resolve('not-a-real-token'));
    }

    public function test_an_expired_token_does_not_resolve(): void
    {
        $start = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $issued = $this->service($start)->issue(new TestIdentity(), ttl: 60);

        $later = $start->modify('+61 seconds');
        self::assertNull($this->service($later)->resolve($issued->plaintext));
    }

    public function test_a_revoked_token_does_not_resolve(): void
    {
        $issued = $this->service()->issue(new TestIdentity());
        $this->service()->revoke($issued->id);

        self::assertNull($this->service()->resolve($issued->plaintext));
    }

    public function test_revoking_a_family_invalidates_every_token_in_it(): void
    {
        $identity = new TestIdentity();
        $issued = $this->service()->issue($identity, kind: TokenKind::Refresh);
        $rotated = $this->service()->rotate($issued->plaintext);

        $this->service()->revokeFamily($issued->family);

        self::assertNull($this->service()->resolve($rotated->plaintext));
    }

    public function test_rotating_a_refresh_token_issues_a_new_one_in_the_same_family(): void
    {
        $issued = $this->service()->issue(new TestIdentity(), scopes: ['a'], kind: TokenKind::Refresh);

        $rotated = $this->service()->rotate($issued->plaintext);

        self::assertSame($issued->family, $rotated->family);
        self::assertNotSame($issued->plaintext, $rotated->plaintext);
        self::assertSame(['a'], $rotated->scopes);
        self::assertSame(TokenKind::Refresh, $rotated->kind);
    }

    public function test_a_rotated_token_no_longer_resolves(): void
    {
        $issued = $this->service()->issue(new TestIdentity(), kind: TokenKind::Refresh);
        $this->service()->rotate($issued->plaintext);

        self::assertNull($this->service()->resolve($issued->plaintext));
    }

    public function test_presenting_an_already_rotated_token_again_throws_and_revokes_the_family(): void
    {
        $issued = $this->service()->issue(new TestIdentity(), kind: TokenKind::Refresh);
        $rotated = $this->service()->rotate($issued->plaintext);

        try {
            $this->service()->rotate($issued->plaintext);
            self::fail('Expected TokenReuseException.');
        } catch (TokenReuseException) {
            // Expected — assertion is that the family below is now dead.
        }

        self::assertNull($this->service()->resolve($rotated->plaintext));
    }

    public function test_presenting_an_already_rotated_token_again_fires_a_critical_alert(): void
    {
        $alerts = new SpyAlertNotifier();
        $issued = $this->service(alerts: $alerts)->issue(new TestIdentity('7'), kind: TokenKind::Refresh);
        $this->service(alerts: $alerts)->rotate($issued->plaintext);

        try {
            $this->service(alerts: $alerts)->rotate($issued->plaintext);
            self::fail('Expected TokenReuseException.');
        } catch (TokenReuseException) {
        }

        $recorded = $alerts->alerts();
        self::assertCount(1, $recorded);
        self::assertSame(AlertSeverity::Critical, $recorded[0]['severity']);
        self::assertSame('7', $recorded[0]['context']['subject_id']);
    }

    public function test_rotating_an_access_token_is_rejected(): void
    {
        $issued = $this->service()->issue(new TestIdentity(), kind: TokenKind::Access);

        $this->expectException(InvalidTokenException::class);
        $this->service()->rotate($issued->plaintext);
    }

    public function test_rotating_an_expired_refresh_token_is_rejected(): void
    {
        $start = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $issued = $this->service($start)->issue(new TestIdentity(), ttl: 60, kind: TokenKind::Refresh);

        $later = $start->modify('+61 seconds');
        $this->expectException(ExpiredTokenException::class);
        $this->service($later)->rotate($issued->plaintext);
    }

    public function test_rotating_a_bogus_token_is_rejected(): void
    {
        $this->expectException(InvalidTokenException::class);
        $this->service()->rotate('not-a-real-token');
    }

    public function test_losing_the_consumption_race_is_handled_as_reuse(): void
    {
        $issued = $this->service()->issue(new TestIdentity('42'), kind: TokenKind::Refresh);
        $inner = $this->repository;
        $racing = new class ($inner) implements TokenRepositoryInterface {
            public function __construct(private readonly InMemoryTokenRepository $inner)
            {
            }

            public function insert(TokenRecord $record): void
            {
                $this->inner->insert($record);
            }

            public function findByHash(string $hash): ?TokenRecord
            {
                return $this->inner->findByHash($hash);
            }

            public function revokeById(string $id): void
            {
                $this->inner->revokeById($id);
            }

            public function revokeIfActive(string $id): bool
            {
                return false;
            }

            public function revokeByFamily(string $family): void
            {
                $this->inner->revokeByFamily($family);
            }

            public function revokeBySubject(string $subjectId): int
            {
                return $this->inner->revokeBySubject($subjectId);
            }

            public function findBySubject(string $subjectId): array
            {
                return $this->inner->findBySubject($subjectId);
            }

            public function deleteBySubject(string $subjectId): int
            {
                return $this->inner->deleteBySubject($subjectId);
            }

            public function deleteExpired(\DateTimeImmutable $before): int
            {
                return $this->inner->deleteExpired($before);
            }
        };
        $alerts = new SpyAlertNotifier();
        $service = new TokenService($racing, $this->crypto, new FixedClock(), $alerts);

        try {
            $service->rotate($issued->plaintext);
            self::fail('Losing the consumption race must be treated as reuse.');
        } catch (TokenReuseException) {
            // expected
        }

        self::assertNotNull($this->repository->findByHash($this->crypto->hmac($issued->plaintext))?->revokedAt);
        self::assertSame(AlertSeverity::Critical, $alerts->alerts()[0]['severity']);
    }

    public function test_tokens_issued_under_a_previous_key_still_resolve_and_rotate(): void
    {
        $access = $this->service()->issue(new TestIdentity('7'));
        $refresh = $this->service()->issue(new TestIdentity('7'), kind: TokenKind::Refresh);
        $this->crypto = new Crypto(new KeyRing([1 => str_repeat('k', 32), 2 => str_repeat('n', 32)], 2));

        self::assertSame('7', $this->service()->resolve($access->plaintext)?->subjectId);
        $rotated = $this->service()->rotate($refresh->plaintext);
        self::assertSame('7', $this->service()->resolve($rotated->plaintext)?->subjectId);
    }

    public function test_token_lifecycle_events_are_audited_without_secrets(): void
    {
        $audit = new InMemoryAuditLogger();
        $service = new TokenService($this->repository, $this->crypto, new FixedClock(), null, $audit);

        $access = $service->issue(new TestIdentity('7'), ['read']);
        $refresh = $service->issue(new TestIdentity('7'), kind: TokenKind::Refresh);
        $service->revoke($access->id);
        $rotated = $service->rotate($refresh->plaintext);
        try {
            $service->rotate($refresh->plaintext);
            self::fail('A replayed refresh token must be rejected.');
        } catch (TokenReuseException) {
        }
        $service->revokeFamily($rotated->family);

        self::assertSame(
            ['token.issued', 'token.issued', 'token.revoked', 'token.rotated', 'token.reuse_detected', 'token.family_revoked'],
            $audit->actions(),
        );
        self::assertSame('7', $audit->events()[0]['actor']?->id());
        self::assertSame("token:{$access->id}", $audit->events()[0]['resource']);
        self::assertSame(['kind' => 'access', 'scopes' => ['read'], 'family' => $access->id], $audit->events()[0]['context']);
        foreach ([$access->plaintext, $refresh->plaintext, $rotated->plaintext, 'v1:'] as $secret) {
            self::assertStringNotContainsString($secret, $audit->dump());
        }
    }

    public function test_revoke_all_for_revokes_every_token_of_the_subject_only(): void
    {
        $service = $this->service();
        $a = new TestIdentity('7');
        $aTokens = [
            $service->issue($a),
            $service->issue($a),
            $service->issue($a, kind: TokenKind::Refresh),
        ];
        $other = $service->issue(new TestIdentity('8'));

        self::assertSame(3, $service->revokeAllFor($a));

        foreach ($aTokens as $issued) {
            self::assertNull($service->resolve($issued->plaintext));
        }
        self::assertNotNull($service->resolve($other->plaintext));
        self::assertSame(0, $service->revokeAllFor($a), 'Tokens already revoked are not counted again.');
    }

    public function test_revoke_all_for_is_audited_with_the_count(): void
    {
        $audit = new InMemoryAuditLogger();
        $service = new TokenService($this->repository, $this->crypto, new FixedClock(), audit: $audit);
        $service->issue(new TestIdentity(7));

        $service->revokeAllFor(new TestIdentity(7));

        $event = $audit->events()[1];
        self::assertSame('token.subject_revoked', $event['action']);
        self::assertSame('subject:7', $event['resource']);
        self::assertSame(['count' => 1], $event['context']);
    }

    public function test_an_integer_subject_id_matches_the_tokens_issued_for_it(): void
    {
        $service = $this->service();
        $service->issue(new TestIdentity(7));

        self::assertCount(1, $service->listFor(new TestIdentity('7')));
        self::assertSame(1, $service->revokeAllFor(new TestIdentity(7)));
    }

    public function test_list_for_returns_only_usable_tokens_as_claims(): void
    {
        $now = new \DateTimeImmutable('2026-01-15T12:00:00+00:00');
        $who = new TestIdentity('7');
        $earlier = $this->service($now->modify('-2 hours'));
        $expired = $earlier->issue($who, ttl: 3600);
        $service = $this->service($now);
        $short = $service->issue($who, ['posts:read'], ttl: 600);
        $long = $service->issue($who, ['posts:write'], ttl: 7200, kind: TokenKind::Refresh);
        $revoked = $service->issue($who);
        $service->revoke($revoked->id);
        $service->issue(new TestIdentity('8'));

        $claims = $service->listFor($who);

        self::assertSame([$long->id, $short->id], array_map(static fn ($c) => $c->id, $claims));
        self::assertSame(['posts:write'], $claims[0]->scopes);
        self::assertSame(TokenKind::Refresh, $claims[0]->kind);
        self::assertNotContains($expired->id, array_map(static fn ($c) => $c->id, $claims));
        foreach ($claims as $claim) {
            self::assertSame('7', $claim->subjectId);
            self::assertStringNotContainsString($long->plaintext, serialize($claim));
        }
    }

    public function test_purge_deletes_through_the_repository(): void
    {
        $now = new \DateTimeImmutable('2026-01-15T12:00:00+00:00');
        $old = $this->service($now->modify('-3 days'))->issue(new TestIdentity('7'), ttl: 60);
        $current = $this->service($now)->issue(new TestIdentity('7'), ttl: 60);

        self::assertSame(1, $this->service($now)->purge($now->modify('-1 day')));

        self::assertSame([$current->id], array_map(static fn ($r) => $r->id, $this->repository->findBySubject('7')));
        self::assertNotSame($old->id, $current->id);
    }
}
