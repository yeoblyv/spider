---
id: api.pii
title: Pii
slug: /api/pii
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **Pii**

# Pii

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Class* · `Spider\Compliance\Pii`

Marks a property as Personally Identifiable Information (PII) for compliance and governance tooling.
Tagging properties with this attribute allows generic helpers, like FieldEncrypter,
to automatically identify and secure data that is subject to GDPR/CCPA before it reaches
standard persistence layers or logs.

