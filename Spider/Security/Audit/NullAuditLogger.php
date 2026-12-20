<?php

declare(strict_types=1);

namespace Spider\Security\Audit;

use Spider\Security\Auth\Identity;

/**
 * Discards audit events: the default for components whose audit logger is
 * optional.
 *
 * @since 1.0.0
 */
final class NullAuditLogger implements AuditLoggerInterface
{
    public function log(string $action, ?Identity $actor, string $resource, array $context = []): void
    {
    }
}
