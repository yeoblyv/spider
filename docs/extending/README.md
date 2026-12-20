---
id: extending.index
title: Extending
slug: /extending
category: Extending
since: 1.0.0
status: draft
---

[Docs](../README.md) / **Extending**

# Extending

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

Extending Spider through the plugin system. A plugin is a Composer package of type `spider-plugin`; an application built from the skeleton finds the installed plugin packages, runs `register()` on each before its own bindings and `boot()` on each after them. Plugins and applications exchange PSR-14 events through `Spider\Event\EventDispatcher`.

## Pages

- [Plugin Authoring Tutorial](./plugin-tutorial.md) - the plugin contract, discovery, events, and the trust and lifecycle rules, with a worked example

## See also

- [Plugin System Architecture (RFC)](../plugin-architecture.md)
- [ADR-0006: Extension contract](../adr/0006-extension-contract.md)
- [Container](../architecture/container.md)

## References

- [R1]: ../plugin-architecture.md "Plugin System Architecture RFC"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
