---
id: api.auditloggerinterface
title: AuditLoggerInterface
slug: /api/auditloggerinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **AuditLoggerInterface**

# AuditLoggerInterface

*Interface* · `Spider\Security\Audit\AuditLoggerInterface`

A dedicated audit logger for recording sensitive security events.
Unlike standard application logging, audit logging records 'who did what, when, and where'
for compliance and forensic purposes. It expects an explicit actor identity and resource.

## Methods

### `log(string $action, ?Spider\Security\Auth\Identity $actor, string $resource, array $context): void` {#auditloggerinterface-log}

Logs a security or compliance event.

| Parameter | Type | Description |
|---|---|---|
| `$action` | `string` | The action performed (e.g., 'user.login', 'data.export'). |
| `$actor` | `?Spider\Security\Auth\Identity` | The identity of the user performing the action, or null if system/anonymous. Never put secrets, token plaintext or hashes into $resource or $context; a client IP address may go into $context (the audit log is the access-controlled place for it). |
| `$resource` | `string` | The resource being acted upon (e.g., 'User:123', 'SystemConfig'). |
| `$context` | `array` | Additional structured context. |

**Returns** `void`
**Since** 1.0.0

