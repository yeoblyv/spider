---
id: adr.extension-contract
title: Extension contract
slug: /adr/0006-extension-contract
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / **ADR-0006**

# Extension contract

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

This decision describes the target for 1.0. Implementation is pending.

## On this page

- [Context](#context)
- [Decision](#decision)
- [Verification](#verification)

## Context

Applications need predictable extension startup and a clear statement of which interfaces can change during the 1.x series.

## Decision

Discover plugins through Composer. Run register() on every PluginInterface implementation before boot() so plugins can use services from other plugins at boot. Provide PSR-14 event dispatch. Defer plugin commands, migrations and Laravel or Symfony adapters beyond 1.0.

## Verification

Test two dependent plugins and the empty plugin list. Check listener ordering and propagation against PSR-14. Mark Redis and S3 adapters, tracing, metrics, MFA, passkeys and compliance APIs with `@experimental`. These APIs can change in 1.x. Keep Predis optional for consumers and test the adapters with Predis ^3.8.
