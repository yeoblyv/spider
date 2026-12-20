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

This decision is implemented: the library ships only `Spider\` and the application skeleton lives in `skeleton/spider-app/` until it moves to its own repository at release time.

## On this page

- [Context](#context)
- [Decision](#decision)
- [Verification](#verification)

## Context

The current checkout registers both Spider and App classes. A consumer upgrading the framework needs to keep its own controllers, configuration and writable files.

## Decision

Publish the library as `yeoblyv/spider`. A separate Composer create-project skeleton, `yeoblyv/spider-skeleton`, owns the App namespace, the Private and Public directories, `bootstrap.php`, the console wiring in `bin/spider`, `.env.example`, the deploy templates and their setup scripts. The application supplies all runtime paths; framework code never resolves paths from its own location. `bootstrap.php` returns the container instead of declaring a global function.

## Verification

`.github/scripts/check-skeleton.sh` creates a project from the skeleton against the checkout, runs the HTTP and CLI entry points with a read-only `vendor/` directory, checks that nothing is written into `vendor/`, then updates the library and checks that application files are unchanged. `.github/scripts/check-consumer.sh` checks that a consumer install of the library registers no App namespace and contains no application files. `tests/Unit/PackageManifestTest.php` guards the library manifest.
