---
id: api.keyringfactory
title: KeyRingFactory
slug: /api/keyringfactory
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **KeyRingFactory**

# KeyRingFactory

*Class* · `Spider\Security\Crypto\KeyRingFactory`

Builds the {@see KeyRing} from configuration: the current key (APP_KEY)
and any previous keys still needed to read data made before a rotation
(APP_PREVIOUS_KEYS, comma-separated). Keys are base64, optionally written
with a `base64:` prefix, and must decode to at least
{@see KeyRing::MIN_KEY_BYTES} bytes.
A key's version is derived from its bytes, so operators never number keys
by hand: moving the current key into APP_PREVIOUS_KEYS keeps its version,
and everything made with it stays readable.

## Methods

### `fromEnvironmentValues(string $appKey, string $previousKeys): Spider\Security\Crypto\KeyRing` {#keyringfactory-fromenvironmentvalues}

| Parameter | Type | Description |
|---|---|---|
| `$appKey` | `string` |  |
| `$previousKeys` | `string` |  |

**Returns** `Spider\Security\Crypto\KeyRing`
**Throws** `InvalidConfigurationException` — When a key is missing, not base64, too short or listed twice.
**Since** 1.0.0

### `decodeKey(string $variable, string $value): string` {#keyringfactory-decodekey}

Decodes one base64 secret (an optional `base64:` prefix is allowed) that must be at least {@see KeyRing::MIN_KEY_BYTES} bytes long.

| Parameter | Type | Description |
|---|---|---|
| `$variable` | `string` | The setting's name, used in the error message. |
| `$value` | `string` |  |

**Returns** `string`
**Throws** `InvalidConfigurationException` — Naming $variable, never the value.
**Since** 1.0.0

### `versionOf(string $key): int` {#keyringfactory-versionof}

The version id of $key: a positive 31-bit number derived from its bytes.

| Parameter | Type | Description |
|---|---|---|
| `$key` | `string` |  |

**Returns** `int`
**Since** 1.0.0

