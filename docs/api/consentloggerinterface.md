---
id: api.consentloggerinterface
title: ConsentLoggerInterface
slug: /api/consentloggerinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **ConsentLoggerInterface**

# ConsentLoggerInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Compliance\Consent\ConsentLoggerInterface`

An immutable audit trail for user consent, satisfying GDPR requirements for proving consent.
Consent must be freely given, specific, and unambiguous. This logger records the
exact moment consent was granted or withdrawn, the specific policy version agreed to,
and the mechanism of consent.

## Methods

### `grant(string $subjectId, string $purpose, array $context): void` {#consentloggerinterface-grant}

Logs the granting of consent for a specific purpose.

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` | The user or subject granting consent. |
| `$purpose` | `string` | The specific purpose or policy (e.g., 'marketing_emails', 'tos_v2'). |
| `$context` | `array` | Additional metadata (e.g., IP address, user agent). |

**Returns** `void`
**Since** 1.0.0

### `withdraw(string $subjectId, string $purpose, array $context): void` {#consentloggerinterface-withdraw}

Logs the withdrawal of consent for a specific purpose.

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` | The user or subject withdrawing consent. |
| `$purpose` | `string` | The specific purpose or policy. |
| `$context` | `array` | Additional metadata. |

**Returns** `void`
**Since** 1.0.0

### `hasConsent(string $subjectId, string $purpose): bool` {#consentloggerinterface-hasconsent}

Checks whether the subject currently holds active consent for the given purpose.

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` | The user or subject. |
| `$purpose` | `string` | The specific purpose or policy. |

**Returns** `bool` — True if the latest record is a grant, false otherwise.
**Since** 1.0.0

