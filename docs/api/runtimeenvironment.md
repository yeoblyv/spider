---
id: api.runtimeenvironment
title: RuntimeEnvironment
slug: /api/runtimeenvironment
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RuntimeEnvironment**

# RuntimeEnvironment

*Class* · `Spider\Config\RuntimeEnvironment`

The validated runtime settings every entry point needs before it does
anything else: APP_ENV, APP_DEBUG and LOG_LEVEL.
- APP_ENV must be exactly `dev` or `prod`; unset or empty refuses to boot.
- APP_DEBUG accepts true/false, 1/0, yes/no and on/off (any case); unset
or empty means false, and debug output is never allowed in prod.
- LOG_LEVEL accepts the eight PSR-3 level names and the aliases warn, err,
crit and emerg (any case); unset or empty means warning in prod and
debug in dev.
- TRUSTED_PROXIES is a comma-separated list of proxy addresses and CIDR
ranges whose X-Forwarded-For and X-Forwarded-Proto headers are believed;
unset or empty trusts no proxy (see {@see TrustedProxies}).
Every failure is an {@see InvalidConfigurationException} whose message
names the variable and the accepted values, never the received value.

## Methods

### `fromArray(array $vars): Spider\Config\RuntimeEnvironment` {#runtimeenvironment-fromarray}

Validates the given variables; a missing variable may be absent, false or ''.

| Parameter | Type | Description |
|---|---|---|
| `$vars` | `array` |  |

**Returns** `Spider\Config\RuntimeEnvironment`
**Throws** `InvalidConfigurationException` — When a variable is missing or invalid.
**Since** 1.0.0

### `fromProcessEnvironment(): Spider\Config\RuntimeEnvironment` {#runtimeenvironment-fromprocessenvironment}

Validates the variables of the current process, after a .env file was loaded.

**Returns** `Spider\Config\RuntimeEnvironment`
**Throws** `InvalidConfigurationException` — When a variable is missing or invalid.
**Since** 1.0.0

### `parseBoolean(string $variable, string $value): bool` {#runtimeenvironment-parseboolean}

Parses a boolean setting written as true/false, 1/0, yes/no or on/off, in any case.

| Parameter | Type | Description |
|---|---|---|
| `$variable` | `string` |  |
| `$value` | `string` |  |

**Returns** `bool`
**Throws** `InvalidConfigurationException` — When $value is none of those.
**Since** 1.0.0

### `name(): string` {#runtimeenvironment-name}

`dev` or `prod`.

**Returns** `string`
**Since** 1.0.0

### `isProduction(): bool` {#runtimeenvironment-isproduction}

**Returns** `bool`
**Since** 1.0.0

### `debug(): bool` {#runtimeenvironment-debug}

Whether error details may be shown; never true in prod.

**Returns** `bool`
**Since** 1.0.0

### `logLevel(): string` {#runtimeenvironment-loglevel}

A PSR-3 level name, lower case.

**Returns** `string`
**Since** 1.0.0

### `trustedProxies(): Spider\Http\TrustedProxies` {#runtimeenvironment-trustedproxies}

The proxies whose forwarding headers are believed; none when TRUSTED_PROXIES is unset.

**Returns** `Spider\Http\TrustedProxies`
**Since** 1.0.0

