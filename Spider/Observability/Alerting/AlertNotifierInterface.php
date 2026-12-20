<?php

declare(strict_types=1);

namespace Spider\Observability\Alerting;

/**
 * The alerting hooks security-and-api-spec.md §II.7 asks the audit log to
 * provide: a way for a genuinely security-relevant event (refresh-token
 * reuse, a throttle lockout, …) to reach a human outside the log file
 * itself. Kept separate from {@see \Spider\Observability\ErrorReporting\ErrorReporterInterface} —
 * that interface is for unexpected application errors, this one is for
 * events that are working exactly as designed but still need eyes on them.
 */
interface AlertNotifierInterface
{
    /**
     * Alerts leave the system (chat, paging), so neither the title nor the
     * context may contain login ids, IP addresses, secrets or token plaintext.
     * Use internal ids instead; the audit log holds the details.
     *
     * @param string $title A short, human-readable summary — becomes the notification's headline.
     * @param array<string, mixed> $context Structured detail. Never a secret, token plaintext, or raw PII — the same scrubbing discipline as the audit log (§II.7).
     */
    public function alert(string $title, AlertSeverity $severity, array $context = []): void;
}
