<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Token;

use Spider\Security\Token\TokenRecord;
use Spider\Security\Token\TokenRepositoryInterface;

/** In-memory TokenRepositoryInterface for fast unit tests of TokenService, per docs/testing.md §4. */
final class InMemoryTokenRepository implements TokenRepositoryInterface
{
    /** @var array<string, TokenRecord> Keyed by hash. */
    private array $byHash = [];

    public function insert(TokenRecord $record): void
    {
        $this->byHash[$record->hash] = $record;
    }

    public function findByHash(string $hash): ?TokenRecord
    {
        return $this->byHash[$hash] ?? null;
    }

    public function revokeById(string $id): void
    {
        foreach ($this->byHash as $hash => $record) {
            if ($record->id === $id) {
                $this->byHash[$hash] = new TokenRecord(
                    $record->id,
                    $record->hash,
                    $record->subjectId,
                    $record->family,
                    $record->kind,
                    $record->scopes,
                    $record->expiresAt,
                    revokedAt: new \DateTimeImmutable(),
                );
            }
        }
    }

    public function revokeIfActive(string $id): bool
    {
        foreach ($this->byHash as $record) {
            if ($record->id === $id) {
                if ($record->revokedAt !== null) {
                    return false;
                }
                $this->revokeById($id);

                return true;
            }
        }

        return false;
    }

    public function revokeByFamily(string $family): void
    {
        foreach ($this->byHash as $hash => $record) {
            if ($record->family === $family) {
                $this->byHash[$hash] = new TokenRecord(
                    $record->id,
                    $record->hash,
                    $record->subjectId,
                    $record->family,
                    $record->kind,
                    $record->scopes,
                    $record->expiresAt,
                    revokedAt: new \DateTimeImmutable(),
                );
            }
        }
    }

    public function revokeBySubject(string $subjectId): int
    {
        $count = 0;
        foreach ($this->byHash as $hash => $record) {
            if ($record->subjectId === $subjectId && $record->revokedAt === null) {
                $this->byHash[$hash] = new TokenRecord(
                    $record->id,
                    $record->hash,
                    $record->subjectId,
                    $record->family,
                    $record->kind,
                    $record->scopes,
                    $record->expiresAt,
                    revokedAt: new \DateTimeImmutable(),
                );
                $count++;
            }
        }

        return $count;
    }

    public function findBySubject(string $subjectId): array
    {
        $records = array_values(array_filter($this->byHash, static fn (TokenRecord $record): bool => $record->subjectId === $subjectId));
        usort($records, static fn (TokenRecord $a, TokenRecord $b): int => [$b->expiresAt, $a->id] <=> [$a->expiresAt, $b->id]);

        return $records;
    }

    public function deleteBySubject(string $subjectId): int
    {
        $before = count($this->byHash);
        $this->byHash = array_filter($this->byHash, static fn (TokenRecord $record): bool => $record->subjectId !== $subjectId);

        return $before - count($this->byHash);
    }

    public function deleteExpired(\DateTimeImmutable $before): int
    {
        $count = count($this->byHash);
        $this->byHash = array_filter(
            $this->byHash,
            static fn (TokenRecord $record): bool => $record->expiresAt >= $before && ($record->revokedAt === null || $record->revokedAt >= $before),
        );

        return $count - count($this->byHash);
    }
}
