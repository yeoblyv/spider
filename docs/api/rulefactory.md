---
id: api.rulefactory
title: RuleFactory
slug: /api/rulefactory
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **RuleFactory**

# RuleFactory

*Class* · `Spider\Validation\Rule\RuleFactory`

Parses one rule token (e.g. "min:3", "in:draft,published") from a schema's pipe-delimited rule string into a {@see RuleInterface}.

## Methods

### `make(string $ruleSpec): Spider\Validation\Rule\RuleInterface` {#rulefactory-make}

| Parameter | Type | Description |
|---|---|---|
| `$ruleSpec` | `string` |  |

**Returns** `Spider\Validation\Rule\RuleInterface`
**Since** 1.0.0

