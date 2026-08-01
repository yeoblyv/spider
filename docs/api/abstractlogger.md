---
id: api.abstractlogger
title: AbstractLogger
slug: /api/abstractlogger
category: API Reference
since: 1.0.0
status: draft
---

[Docs](../README.md) / [API Reference](./README.md) / **AbstractLogger**

# AbstractLogger

*Abstract class* · `Spider\Log\AbstractLogger`

Base for Spider's PSR-3 loggers.
The eight level-shortcut methods (`emergency()` … `debug()`) come from
{@see \Psr\Log\AbstractLogger} via {@see \Psr\Log\LoggerTrait}; this class
adds the message-interpolation and context-stringification helpers every
concrete logger needs, so they are written once.

