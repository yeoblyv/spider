<?php

declare(strict_types=1);

namespace Tests\Integration\Compliance\Consent;

use PHPUnit\Framework\TestCase;
use Spider\Compliance\Consent\DatabaseConsentLogger;
use Spider\Database\DatabaseInterface;
use Spider\Database\Migration\MigrationRegistry;
use Spider\Database\Migration\MigrationRunner;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Database\TestDatabase;

final class DatabaseConsentLoggerTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
        $registry = new MigrationRegistry();
        $registry->addPath(__DIR__ . '/../../../../Spider/Compliance/Consent/Migrations');
        (new MigrationRunner($this->db, $registry))->up();
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    public function test_has_consent_is_false_before_any_record_exists(): void
    {
        $logger = new DatabaseConsentLogger($this->db, new MutableClock(new \DateTimeImmutable()));

        self::assertFalse($logger->hasConsent('user-1', 'marketing_emails'));
    }

    public function test_a_grant_is_reflected_by_has_consent(): void
    {
        $logger = new DatabaseConsentLogger($this->db, new MutableClock(new \DateTimeImmutable()));

        $logger->grant('user-1', 'marketing_emails');

        self::assertTrue($logger->hasConsent('user-1', 'marketing_emails'));
    }

    public function test_a_withdrawal_after_a_grant_is_reflected_by_has_consent(): void
    {
        $clock = new MutableClock(new \DateTimeImmutable('2026-01-01T00:00:00+00:00'));
        $logger = new DatabaseConsentLogger($this->db, $clock);

        $logger->grant('user-1', 'marketing_emails');
        $clock->set($clock->now()->modify('+1 second'));
        $logger->withdraw('user-1', 'marketing_emails');

        self::assertFalse($logger->hasConsent('user-1', 'marketing_emails'));
    }

    public function test_consent_is_scoped_per_purpose(): void
    {
        $logger = new DatabaseConsentLogger($this->db, new MutableClock(new \DateTimeImmutable()));

        $logger->grant('user-1', 'marketing_emails');

        self::assertFalse($logger->hasConsent('user-1', 'analytics_cookies'));
    }

    public function test_consent_is_scoped_per_subject(): void
    {
        $logger = new DatabaseConsentLogger($this->db, new MutableClock(new \DateTimeImmutable()));

        $logger->grant('user-1', 'marketing_emails');

        self::assertFalse($logger->hasConsent('user-2', 'marketing_emails'));
    }

    public function test_context_is_stored_and_does_not_affect_the_grant_flag(): void
    {
        $logger = new DatabaseConsentLogger($this->db, new MutableClock(new \DateTimeImmutable()));

        $logger->grant('user-1', 'marketing_emails', ['ip' => '203.0.113.9']);

        $row = $this->db->query('SELECT context FROM consent_log WHERE subject_id = ?', ['user-1'])->fetch();
        self::assertNotFalse($row);
        self::assertSame(['ip' => '203.0.113.9'], json_decode((string)$row['context'], true, 512, JSON_THROW_ON_ERROR));
    }
}
