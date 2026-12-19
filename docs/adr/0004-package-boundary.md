---
id: adr.package-boundary
title: Package boundary
slug: /adr/0004-package-boundary
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / **ADR-0004**

# Package boundary

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

This decision describes the target for 1.0. Implementation is pending.

## On this page

- [Context](#context)
- [Decision](#decision)
- [Verification](#verification)

## Context

The current checkout registers both Spider and App classes. A consumer upgrading the framework needs to keep its own controllers, configuration and writable files.

## Decision

Publish the library as `yeoblyv/spider`. A separate Composer create-project skeleton owns the App namespace, Private and Public directories, bootstrap and console wiring. The application supplies all runtime paths. The skeleton package name remains open.

## Verification

Create a project in an empty directory. Run HTTP and CLI entry points with a read-only vendor directory, then update the library. Application files and runtime data must survive unchanged. Inspect the library archive for sample code and fonts.
