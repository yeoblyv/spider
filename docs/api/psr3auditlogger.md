---
id: api.psr3auditlogger
title: Psr3AuditLogger
slug: /api/psr3auditlogger
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **Psr3AuditLogger**

# Psr3AuditLogger

*Class* · `Spider\Security\Audit\Psr3AuditLogger`

Implements the AuditLoggerInterface by wrapping a standard PSR-3 logger.
It normalizes the audit event into a structured JSON string to ensure that
audit trails are parseable, and prevents accidental object leakage that could
expose PII in standard logs.

## Methods

### `__construct(Psr\Log\LoggerInterface $logger): mixed` {#psr3auditlogger-__construct}

Constructs a new Psr3AuditLogger.

| Parameter | Type | Description |
|---|---|---|
| `$logger` | `Psr\Log\LoggerInterface` | The underlying PSR-3 logger instance. |

**Returns** `mixed`
**Since** 1.0.0

### `log(string $action, ?Spider\Security\Auth\Identity $actor, string $resource, array $context): void` {#psr3auditlogger-log}

Logs a security or compliance event.

| Parameter | Type | Description |
|---|---|---|
| `$action` | `string` | The action performed (e.g., 'user.login', 'data.export'). |
| `$actor` | `?Spider\Security\Auth\Identity` | The identity of the user performing the action, or null if system/anonymous. |
| `$resource` | `string` | The resource being acted upon (e.g., 'User:123', 'SystemConfig'). |
| `$context` | `array` | Additional structured context. |

**Returns** `void`
**Since** 1.0.0

