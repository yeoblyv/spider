<?php

declare(strict_types=1);

namespace Spider\Security\Audit;

use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Spider\Clock\SystemClock;
use Spider\Security\Auth\Identity;

/**
 * Implements the AuditLoggerInterface by wrapping a standard PSR-3 logger.
 *
 * It normalizes the audit event into a structured JSON string to ensure that
 * audit trails are parseable, and prevents accidental object leakage that could
 * expose PII in standard logs.
 *
 * @since 1.0.0
 */
final class Psr3AuditLogger implements AuditLoggerInterface
{
    private readonly ClockInterface $clock;

    /**
     * @param LoggerInterface $logger The underlying PSR-3 logger. Give it its
     *                                own channel and file, so the application's
     *                                LOG_LEVEL never filters audit entries.
     * @param ClockInterface|null $clock Source of the entry timestamp (UTC).
     * @param string $level The PSR-3 level audit entries are written at.
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        ?ClockInterface $clock = null,
        private readonly string $level = LogLevel::NOTICE,
    ) {
        $this->clock = $clock ?? new SystemClock();
    }

    /**
     * Logs a security or compliance event.
     *
     * @param string $action The action performed (e.g., 'user.login', 'data.export').
     * @param Identity|null $actor The identity of the user performing the action, or null if system/anonymous.
     * @param string $resource The resource being acted upon (e.g., 'User:123', 'SystemConfig').
     * @param array<string, mixed> $context Additional structured context.
     */
    public function log(string $action, ?Identity $actor, string $resource, array $context = []): void
    {
        $auditData = [
            'action' => $action,
            'actor_id' => $actor !== null ? (string) $actor->id() : null,
            'resource' => $resource,
            'context' => $this->sanitizeContext($context),
            'timestamp' => $this->clock->now()->setTimezone(new \DateTimeZone('UTC'))->format(\DateTimeInterface::ATOM),
        ];

        // We serialize to JSON immediately to guarantee the PSR-3 logger backend
        // doesn't serialize objects in a way that leaks sensitive internal state.
        // JSON_THROW_ON_ERROR: an audit entry that failed to serialize must
        // never be silently dropped, so encoding failure surfaces as an
        // exception instead of json_encode()'s string|false return.
        $this->logger->log($this->level, json_encode($auditData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    private function sanitizeContext(array $context): array
    {
        // Objects are replaced by their class name, Stringable ones included:
        // a __toString() can expose anything, so no object state reaches the log.
        $sanitized = [];
        foreach ($context as $key => $value) {
            if (is_object($value)) {
                $sanitized[$key] = $value::class;
            } elseif (is_array($value)) {
                $sanitized[$key] = $this->sanitizeContext($value);
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
