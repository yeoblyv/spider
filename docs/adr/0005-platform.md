---
id: adr.platform
title: Supported runtime
slug: /adr/0005-platform
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / **ADR-0005**

# Supported runtime

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

This decision describes the target for 1.0. Implementation is pending.

## On this page

- [Context](#context)
- [Decision](#decision)
- [Verification](#verification)

## Context

The lock file, CI matrix and production installation must agree on the minimum runtime. SQLite tests alone cannot establish MySQL migration behavior.

## Decision

Target PHP 8.3 or later and resolve dependencies against 8.3.0. Test PHP 8.3, 8.4 and 8.5 on Linux, macOS and Windows. Raise the minimum in a minor release after security support ends. Support MySQL 8.0 or later in production and reserve SQLite for tests. Support nginx and Apache with PHP-FPM. Configure trusted proxies explicitly.

## Verification

Install from the lock file on every matrix entry. Apply and roll back all framework migrations on MySQL. Exercise both web server configurations with the application web root.
