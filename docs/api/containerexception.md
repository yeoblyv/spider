---
id: api.containerexception
title: ContainerException
slug: /api/containerexception
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **ContainerException**

# ContainerException

*Class* · `Spider\Container\ContainerException`

Thrown by {@see Container::get()} for a resolution failure other than a
missing entry: an unresolvable constructor parameter, a non-instantiable
class, or a circular dependency.

