---
id: api.tokenrepositoryinterface
title: TokenRepositoryInterface
slug: /api/tokenrepositoryinterface
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenRepositoryInterface**

# TokenRepositoryInterface

*Interface* · `Spider\Security\Token\TokenRepositoryInterface`

Storage boundary for token records, so {@see TokenService} never depends on a concrete database.

## Methods

### `insert(Spider\Security\Token\TokenRecord $record): void` {#tokenrepositoryinterface-insert}

| Parameter | Type | Description |
|---|---|---|
| `$record` | `Spider\Security\Token\TokenRecord` |  |

**Returns** `void`
**Since** 1.0.0

### `findByHash(string $hash): ?Spider\Security\Token\TokenRecord` {#tokenrepositoryinterface-findbyhash}

Looked up regardless of expiry/revocation state — callers decide what those mean.

| Parameter | Type | Description |
|---|---|---|
| `$hash` | `string` |  |

**Returns** `?Spider\Security\Token\TokenRecord`
**Since** 1.0.0

### `revokeById(string $id): void` {#tokenrepositoryinterface-revokebyid}

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `revokeIfActive(string $id): bool` {#tokenrepositoryinterface-revokeifactive}

Revoke the token only if it is not revoked yet. Of several concurrent calls for the same token, exactly one returns true.

| Parameter | Type | Description |
|---|---|---|
| `$id` | `string` |  |

**Returns** `bool` — True when this call revoked the token.
**Since** 1.0.0

### `revokeByFamily(string $family): void` {#tokenrepositoryinterface-revokebyfamily}

| Parameter | Type | Description |
|---|---|---|
| `$family` | `string` |  |

**Returns** `void`
**Since** 1.0.0

### `revokeBySubject(string $subjectId): int` {#tokenrepositoryinterface-revokebysubject}

Revokes every token of $subjectId that is not revoked yet.

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` |  |

**Returns** `int` — The number of tokens this call revoked.
**Since** 1.0.0

### `findBySubject(string $subjectId): array` {#tokenrepositoryinterface-findbysubject}

Every token of $subjectId, revoked and expired ones included, the latest expiry first.

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` |  |

**Returns** `list<TokenRecord>`
**Since** 1.0.0

### `deleteBySubject(string $subjectId): int` {#tokenrepositoryinterface-deletebysubject}

Deletes every token of $subjectId, as part of erasing the subject's data.

| Parameter | Type | Description |
|---|---|---|
| `$subjectId` | `string` |  |

**Returns** `int` — The number of tokens deleted.
**Since** 1.0.0

### `deleteExpired(DateTimeImmutable $before): int` {#tokenrepositoryinterface-deleteexpired}

Deletes the tokens that expired, or were revoked, before $before.

| Parameter | Type | Description |
|---|---|---|
| `$before` | `DateTimeImmutable` |  |

**Returns** `int` — The number of tokens deleted.
**Since** 1.0.0

