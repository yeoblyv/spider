---
id: api.trustedproxies
title: TrustedProxies
slug: /api/trustedproxies
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TrustedProxies**

# TrustedProxies

*Class* · `Spider\Http\TrustedProxies`

The proxies whose forwarding headers are believed: a list of IPv4 and IPv6
addresses and CIDR ranges, as configured in TRUSTED_PROXIES. An empty list
trusts no proxy. There is no wildcard, and a range covering every address
(`/0`) is rejected.
Addresses are compared in binary. IPv4-mapped IPv6 addresses
(`::ffff:10.0.0.1`, as dual-stack sockets report IPv4 peers) are treated
as the IPv4 address they carry.

## Methods

### `none(): Spider\Http\TrustedProxies` {#trustedproxies-none}

Trusts no proxy.

**Returns** `Spider\Http\TrustedProxies`
**Since** 1.0.0

### `fromString(string $csv): Spider\Http\TrustedProxies` {#trustedproxies-fromstring}

Parses a comma-separated list such as `10.0.0.0/8, 192.0.2.10, 2001:db8::/32`.

| Parameter | Type | Description |
|---|---|---|
| `$csv` | `string` |  |

**Returns** `Spider\Http\TrustedProxies`
**Throws** `\InvalidArgumentException` — When an entry is not an address or a valid CIDR range; the message gives its position, not its text.
**Since** 1.0.0

### `contains(string $ip): bool` {#trustedproxies-contains}

Whether $ip is one of the trusted proxies. An invalid address is never trusted.

| Parameter | Type | Description |
|---|---|---|
| `$ip` | `string` |  |

**Returns** `bool`
**Since** 1.0.0

### `isEmpty(): bool` {#trustedproxies-isempty}

**Returns** `bool`
**Since** 1.0.0

### `normalize(string $ip): ?string` {#trustedproxies-normalize}

$ip in canonical text form, with an IPv4-mapped IPv6 address reduced to IPv4; null when $ip is not an IP address.

| Parameter | Type | Description |
|---|---|---|
| `$ip` | `string` |  |

**Returns** `?string`
**Since** 1.0.0

