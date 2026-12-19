---
id: adr.application-defaults
title: Application defaults
slug: /adr/0007-application-defaults
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / **ADR-0007**

# Application defaults

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

This decision describes the target for 1.0. Implementation is pending.

## On this page

- [Context](#context)
- [Decision](#decision)
- [Verification](#verification)

## Context

The application creates services for web and console entry points. Configuration errors should surface before either entry point starts processing work.

## Decision

Require a valid APP_ENV and implement APP_DEBUG explicitly. Build the key ring and dependent services from APP_KEY and reject keys shorter than 32 bytes. Keep the key version with token hashes to support planned rotation. Escape template output by default and require an explicit `$raw()` call for trusted markup.

## Verification

Cover missing and invalid configuration in both entry points. Verify that retained key versions continue to work after rotation. Render the same value through escaped and explicit raw output and compare the results.
