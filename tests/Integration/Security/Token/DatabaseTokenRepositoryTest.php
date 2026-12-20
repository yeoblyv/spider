<?php

declare(strict_types=1);

namespace Tests\Integration\Security\Token;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Spider\Security\Token\DatabaseTokenRepository;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenRecord;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Database\TestDatabase;

final class DatabaseTokenRepositoryTest extends TestCase
{
    private DatabaseInterface $db;
    private DatabaseTokenRepository $repository;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();

        $registry = new MigrationRegistry();
        $registry->addPath(__DIR__ . '/../../../../Spider/Security/Token/Migrations');
        (new MigrationRunner($this->db, $registry))->up();

        $this->repository = new DatabaseTokenRepository($this->db, new FixedClock());
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    private function record(string $id = 'tok-1', string $hash = 'hash-1', ?\DateTimeImmutable $revokedAt = null): TokenRecord
    {
        return new TokenRecord(
            id: $id,
            hash: $hash,
            subjectId: '42',
            family: $id,
            kind: TokenKind::Access,
            scopes: ['posts:write', 'posts:read'],
            expiresAt: new \DateTimeImmutable('2026-01-15T13:00:00+00:00'),
            revokedAt: $revokedAt,
        );
    }

    public function test_an_inserted_record_round_trips_through_find_by_hash(): void
    {
        $this->repository->insert($this->record());

        $found = $this->repository->findByHash('hash-1');

        self::assertNotNull($found);
        self::assertSame('tok-1', $found->id);
        self::assertSame('42', $found->subjectId);
        self::assertSame(['posts:write', 'posts:read'], $found->scopes);
        self::assertSame(TokenKind::Access, $found->kind);
        self::assertNull($found->revokedAt);
    }

    public function test_an_unknown_hash_returns_null(): void
    {
        self::assertNull($this->repository->findByHash('no-such-hash'));
    }

    public function test_revoke_by_id_sets_revoked_at(): void
    {
        $this->repository->insert($this->record());

        $this->repository->revokeById('tok-1');

        self::assertNotNull($this->repository->findByHash('hash-1')->revokedAt);
    }

    public function test_revoke_by_family_revokes_every_member(): void
    {
        $this->repository->insert(new TokenRecord('tok-1', 'hash-1', '42', 'fam-1', TokenKind::Refresh, [], new \DateTimeImmutable('2026-01-15T13:00:00+00:00')));
        $this->repository->insert(new TokenRecord('tok-2', 'hash-2', '42', 'fam-1', TokenKind::Refresh, [], new \DateTimeImmutable('2026-01-15T13:00:00+00:00')));

        $this->repository->revokeByFamily('fam-1');

        self::assertNotNull($this->repository->findByHash('hash-1')->revokedAt);
        self::assertNotNull($this->repository->findByHash('hash-2')->revokedAt);
    }

    public function test_the_token_hash_column_rejects_a_duplicate(): void
    {
        $this->repository->insert($this->record('tok-1', 'same-hash'));

        // The MySQL driver rethrows driver errors as RuntimeException; PDOException
        // (SQLite) is a subclass.
        $this->expectException(\RuntimeException::class);
        $this->repository->insert($this->record('tok-2', 'same-hash'));
    }

    public function test_revoke_if_active_returns_true_once_then_false(): void
    {
        $this->repository->insert($this->record());

        self::assertTrue($this->repository->revokeIfActive('tok-1'));
        self::assertFalse($this->repository->revokeIfActive('tok-1'));
        self::assertNotNull($this->repository->findByHash('hash-1')?->revokedAt);
    }

    public function test_revoke_if_active_returns_false_for_an_unknown_token(): void
    {
        self::assertFalse($this->repository->revokeIfActive('missing'));
    }

    public function test_a_versioned_hash_round_trips_at_full_width(): void
    {
        $hash = 'v2147483647:' . str_repeat('f', 64);
        $this->repository->insert($this->record('tok-wide', $hash));

        self::assertSame('tok-wide', $this->repository->findByHash($hash)?->id);
    }

    private function tokenFor(string $id, string $subject, string $expiresAt, ?string $revokedAt = null): TokenRecord
    {
        return new TokenRecord(
            id: $id,
            hash: 'hash-' . $id,
            subjectId: $subject,
            family: $id,
            kind: TokenKind::Access,
            scopes: [],
            expiresAt: new \DateTimeImmutable($expiresAt),
            revokedAt: $revokedAt === null ? null : new \DateTimeImmutable($revokedAt),
        );
    }

    private function storedTokens(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) AS n FROM tokens')->fetch()['n'];
    }

    public function test_revoke_by_subject_revokes_only_active_tokens_of_that_subject(): void
    {
        $this->repository->insert($this->tokenFor('a1', '7', '2026-01-16T00:00:00+00:00'));
        $this->repository->insert($this->tokenFor('a2', '7', '2026-01-16T00:00:00+00:00'));
        $this->repository->insert($this->tokenFor('a3', '7', '2026-01-16T00:00:00+00:00', '2026-01-10T00:00:00+00:00'));
        $this->repository->insert($this->tokenFor('b1', '8', '2026-01-16T00:00:00+00:00'));

        self::assertSame(2, $this->repository->revokeBySubject('7'));
        self::assertSame(0, $this->repository->revokeBySubject('7'));

        self::assertNotNull($this->repository->findByHash('hash-a1')?->revokedAt);
        self::assertSame('2026-01-10 00:00:00', $this->repository->findByHash('hash-a3')?->revokedAt?->format('Y-m-d H:i:s'));
        self::assertNull($this->repository->findByHash('hash-b1')?->revokedAt);
    }

    public function test_find_by_subject_returns_every_token_latest_expiry_first(): void
    {
        $this->repository->insert($this->tokenFor('early', '7', '2026-01-15T13:00:00+00:00'));
        $this->repository->insert($this->tokenFor('late', '7', '2026-01-20T00:00:00+00:00', '2026-01-15T11:00:00+00:00'));
        $this->repository->insert($this->tokenFor('mid', '7', '2026-01-16T00:00:00+00:00'));
        $this->repository->insert($this->tokenFor('other', '8', '2026-01-30T00:00:00+00:00'));

        $ids = array_map(static fn (TokenRecord $r): string => $r->id, $this->repository->findBySubject('7'));

        self::assertSame(['late', 'mid', 'early'], $ids);
        self::assertSame([], $this->repository->findBySubject('unknown'));
    }

    public function test_delete_by_subject_removes_only_that_subjects_rows(): void
    {
        $this->repository->insert($this->tokenFor('a1', '7', '2026-01-16T00:00:00+00:00'));
        $this->repository->insert($this->tokenFor('a2', '7', '2026-01-16T00:00:00+00:00', '2026-01-10T00:00:00+00:00'));
        $this->repository->insert($this->tokenFor('b1', '8', '2026-01-16T00:00:00+00:00'));

        self::assertSame(2, $this->repository->deleteBySubject('7'));

        self::assertSame(1, $this->storedTokens());
        self::assertNotNull($this->repository->findByHash('hash-b1'));
    }

    public function test_delete_expired_removes_expired_and_revoked_rows_before_the_cutoff(): void
    {
        $previous = date_default_timezone_get();
        date_default_timezone_set('Pacific/Kiritimati');
        try {
            $cutoff = new \DateTimeImmutable('2026-01-15T12:00:00+00:00');
            $this->repository->insert($this->tokenFor('expired', '7', '2026-01-15T11:59:59+00:00'));
            $this->repository->insert($this->tokenFor('at-cutoff', '7', '2026-01-15T12:00:00+00:00'));
            $this->repository->insert($this->tokenFor('revoked-before', '7', '2026-02-01T00:00:00+00:00', '2026-01-15T11:00:00+00:00'));
            $this->repository->insert($this->tokenFor('revoked-after', '7', '2026-02-01T00:00:00+00:00', '2026-01-15T12:30:00+00:00'));
            $this->repository->insert($this->tokenFor('active', '7', '2026-02-01T00:00:00+00:00'));

            // The same instant written in another zone must cut at the same place.
            self::assertSame(2, $this->repository->deleteExpired($cutoff->setTimezone(new \DateTimeZone('America/Adak'))));
        } finally {
            date_default_timezone_set($previous);
        }

        $ids = array_map(static fn (TokenRecord $r): string => $r->id, $this->repository->findBySubject('7'));
        sort($ids);
        self::assertSame(['active', 'at-cutoff', 'revoked-after'], $ids);
    }
}
