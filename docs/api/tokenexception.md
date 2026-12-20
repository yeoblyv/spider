---
id: api.tokenexception
title: TokenException
slug: /api/tokenexception
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenException**

# TokenException

*Abstract class* · `Spider\Security\Token\TokenException`

A presented token was rejected. Error middleware answers every subclass
with 401, without revealing which check failed.

