<?php

declare(strict_types=1);

namespace Spider\Compliance\Consent;

/**
 * An immutable audit trail for user consent, satisfying GDPR requirements for proving consent.
 *
 * Consent must be freely given, specific, and unambiguous. This logger records the
 * exact moment consent was granted or withdrawn, the specific policy version agreed to,
 * and the mechanism of consent.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @since 1.0.0
 */
interface ConsentLoggerInterface
{
    /**
     * Logs the granting of consent for a specific purpose.
     *
     * @param string $subjectId The user or subject granting consent.
     * @param string $purpose The specific purpose or policy (e.g., 'marketing_emails', 'tos_v2').
     * @param array<string, mixed> $context Additional metadata (e.g., IP address, user agent).
     */
    public function grant(string $subjectId, string $purpose, array $context = []): void;

    /**
     * Logs the withdrawal of consent for a specific purpose.
     *
     * @param string $subjectId The user or subject withdrawing consent.
     * @param string $purpose The specific purpose or policy.
     * @param array<string, mixed> $context Additional metadata.
     */
    public function withdraw(string $subjectId, string $purpose, array $context = []): void;

    /**
     * Checks whether the subject currently holds active consent for the given purpose.
     *
     * @param string $subjectId The user or subject.
     * @param string $purpose The specific purpose or policy.
     * @return bool True if the latest record is a grant, false otherwise.
     */
    public function hasConsent(string $subjectId, string $purpose): bool;
}
