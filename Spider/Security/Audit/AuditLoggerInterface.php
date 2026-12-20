<?php

declare(strict_types=1);

namespace Spider\Security\Audit;

use Spider\Security\Auth\Identity;

/**
 * A dedicated audit logger for recording sensitive security events.
 *
 * Unlike standard application logging, audit logging records 'who did what, when, and where'
 * for compliance and forensic purposes. It expects an explicit actor identity and resource.
 *
 * @since 1.0.0
 */
interface AuditLoggerInterface
{
    /**
     * Logs a security or compliance event.
     *
     * @param string $action The action performed (e.g., 'user.login', 'data.export').
     * @param Identity|null $actor The identity of the user performing the action, or null if system/anonymous.
     *                            Never put secrets, token plaintext or hashes into $resource or $context;
     *                            a client IP address may go into $context (the audit log is the
     *                            access-controlled place for it).
     * @param string $resource The resource being acted upon (e.g., 'User:123', 'SystemConfig').
     * @param array<string, mixed> $context Additional structured context.
     */
    public function log(string $action, ?Identity $actor, string $resource, array $context = []): void;
}
