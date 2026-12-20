<?php

declare(strict_types=1);

namespace Spider\Security\Token;

use Psr\Clock\ClockInterface;
use Spider\Database\DatabaseInterface;
use Spider\Database\Identifier;
use Spider\Database\Query;

/** {@see TokenRepositoryInterface} backed by the query builder; see Migrations/ for the `tokens` table this expects. */
final class DatabaseTokenRepository implements TokenRepositoryInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ClockInterface $clock,
        private readonly string $table = 'tokens',
    ) {
    }

    public function insert(TokenRecord $record): void
    {
        $this->query()->insert([
            'id' => $record->id,
            'token_hash' => $record->hash,
            'subject_id' => $record->subjectId,
            'family' => $record->family,
            'kind' => $record->kind->value,
            'scopes' => json_encode($record->scopes, JSON_THROW_ON_ERROR),
            'expires_at' => $this->format($record->expiresAt),
            'revoked_at' => $record->revokedAt !== null ? $this->format($record->revokedAt) : null,
            'created_at' => $this->format($this->clock->now()),
        ]);
    }

    public function findByHash(string $hash): ?TokenRecord
    {
        $row = $this->query()->where('token_hash', $hash)->first();

        return $row === null ? null : $this->hydrate($row);
    }

    public function revokeById(string $id): void
    {
        $this->query()->where('id', $id)->update(['revoked_at' => $this->format($this->clock->now())]);
    }

    public function revokeIfActive(string $id): bool
    {
        $sql = sprintf(
            'UPDATE %1$s SET %2$s = ? WHERE %3$s = ? AND %2$s IS NULL',
            Identifier::quote($this->table),
            Identifier::quote('revoked_at'),
            Identifier::quote('id'),
        );

        return $this->db->query($sql, [$this->format($this->clock->now()), $id])->rowCount() === 1;
    }

    public function revokeByFamily(string $family): void
    {
        $this->query()->where('family', $family)->update(['revoked_at' => $this->format($this->clock->now())]);
    }

    public function revokeBySubject(string $subjectId): int
    {
        return $this->query()
            ->where('subject_id', $subjectId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => $this->format($this->clock->now())]);
    }

    public function findBySubject(string $subjectId): array
    {
        $rows = $this->query()
            ->where('subject_id', $subjectId)
            ->orderBy('expires_at', 'DESC')
            ->orderBy('id')
            ->get();

        return array_values(array_map($this->hydrate(...), $rows));
    }

    public function deleteBySubject(string $subjectId): int
    {
        return $this->query()->where('subject_id', $subjectId)->delete();
    }

    public function deleteExpired(\DateTimeImmutable $before): int
    {
        $cutoff = $this->format($before);

        return $this->query()
            ->where('expires_at', '<', $cutoff)
            ->orWhere('revoked_at', '<', $cutoff)
            ->delete();
    }

    private function query(): Query
    {
        return (new Query($this->db))->table($this->table);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): TokenRecord
    {
        /** @var list<string> $scopes */
        $scopes = json_decode((string)$row['scopes'], true, 512, JSON_THROW_ON_ERROR);

        return new TokenRecord(
            id: (string)$row['id'],
            hash: (string)$row['token_hash'],
            subjectId: (string)$row['subject_id'],
            family: (string)$row['family'],
            kind: TokenKind::from((string)$row['kind']),
            scopes: $scopes,
            expiresAt: $this->parse((string)$row['expires_at']),
            revokedAt: $row['revoked_at'] !== null ? $this->parse((string)$row['revoked_at']) : null,
        );
    }

    private function format(\DateTimeImmutable $dt): string
    {
        return $dt->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }

    private function parse(string $value): \DateTimeImmutable
    {
        return new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
    }
}
