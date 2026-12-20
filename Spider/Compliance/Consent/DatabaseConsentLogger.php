<?php

declare(strict_types=1);

namespace Spider\Compliance\Consent;

use Psr\Clock\ClockInterface;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;

/**
 * {@see ConsentLoggerInterface} backed by the query builder: every grant()/
 * withdraw() call appends a new row rather than mutating one, so the table
 * itself is the audit trail GDPR requires — see Migrations/ for the
 * `consent_log` table this expects.
 *
 * hasConsent() breaks ties on `recorded_at` (DATETIME, one-second
 * resolution) by insertion order, so a grant and withdrawal recorded in the
 * same second resolve to whichever was written last — the same timestamp
 * granularity every other DB-backed table in this framework already accepts.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class DatabaseConsentLogger implements ConsentLoggerInterface
{
    private const DATE_FORMAT = 'Y-m-d H:i:s';

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ClockInterface $clock,
        private readonly string $table = 'consent_log',
    ) {
    }

    public function grant(string $subjectId, string $purpose, array $context = []): void
    {
        $this->record($subjectId, $purpose, true, $context);
    }

    public function withdraw(string $subjectId, string $purpose, array $context = []): void
    {
        $this->record($subjectId, $purpose, false, $context);
    }

    public function hasConsent(string $subjectId, string $purpose): bool
    {
        $row = $this->query()
            ->where('subject_id', $subjectId)
            ->where('purpose', $purpose)
            ->orderBy('recorded_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->first();

        return $row !== null && (bool)$row['granted'];
    }

    /** @param array<string, mixed> $context */
    private function record(string $subjectId, string $purpose, bool $granted, array $context): void
    {
        $this->query()->insert([
            'id' => bin2hex(random_bytes(16)),
            'subject_id' => $subjectId,
            'purpose' => $purpose,
            'granted' => $granted ? 1 : 0,
            'context' => json_encode($context, JSON_THROW_ON_ERROR),
            'recorded_at' => $this->format($this->clock->now()),
        ]);
    }

    private function query(): Query
    {
        return (new Query($this->db))->table($this->table);
    }

    private function format(\DateTimeImmutable $dt): string
    {
        return $dt->setTimezone(new \DateTimeZone('UTC'))->format(self::DATE_FORMAT);
    }
}
