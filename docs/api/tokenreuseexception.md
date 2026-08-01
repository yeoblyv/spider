---
id: api.tokenreuseexception
title: TokenReuseException
slug: /api/tokenreuseexception
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **TokenReuseException**

# TokenReuseException

*Class* · `Spider\Security\Token\TokenReuseException`

Thrown by {@see TokenServiceInterface::rotate()} when an already-rotated
(single-use) refresh token is presented again — a signal that the token
chain has been compromised. The entire family is revoked before this is thrown.

