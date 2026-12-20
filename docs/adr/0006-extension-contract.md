---
id: adr.extension-contract
title: Extension contract
slug: /adr/0006-extension-contract
category: Architecture
since: 1.0.0
status: draft
---

[Docs](../README.md) / **ADR-0006**

# Extension contract

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)

This decision is implemented for 1.0: `Spider\Plugin\PluginInterface`, `ComposerPluginDiscovery` and `PluginManager` provide the plugin contract, Composer discovery and the register-then-boot lifecycle, and `Spider\Event\EventDispatcher` with `ListenerProvider` provide PSR-14 event dispatch. The application skeleton wires them; the [plugin tutorial](../extending/plugin-tutorial.md) documents the contract.

## On this page

- [Context](#context)
- [Decision](#decision)
- [Verification](#verification)

## Context

Applications need predictable extension startup and a clear statement of which interfaces can change during the 1.x series.

## Decision

Discover plugins through Composer. Run register() on every PluginInterface implementation before boot() so plugins can use services from other plugins at boot. Provide PSR-14 event dispatch. Defer plugin commands, migrations and Laravel or Symfony adapters beyond 1.0.

As shipped:

- A plugin is an installed Composer package of type `spider-plugin` that names its entry class in `extra.spider.plugin` of its composer.json. The class implements `PluginInterface` and is instantiated without constructor arguments.
- Discovery reads the array in `vendor/composer/installed.php` (Composer 2.1 or later, required as `composer-runtime-api` ^2.1) from a vendor directory the application passes in, orders plugins by package name, checks every entry class before instantiating any, and writes nothing. A plugin that cannot be loaded stops boot with a `PluginException` that names the package.
- The skeleton registers every plugin before it binds its own services, so an application binding for the same id wins, and boots every plugin last. Plugin routes are part of the live route table that `route:cache` stores.
- The framework requires `psr/event-dispatcher` ^1.0 at runtime. Framework lifecycle events, such as "request received" or "response sent", are additive and are deferred to 1.x with the other items above.

## Verification

Test two dependent plugins and the empty plugin list (`tests/Unit/Plugin/PluginManagerTest.php`, `tests/Integration/Skeleton/PluginWiringTest.php`). Check listener ordering and propagation against PSR-14 (`tests/Unit/Event/ListenerProviderTest.php`, `tests/Contract/EventDispatcherPsr14Test.php`). `.github/scripts/check-skeleton.sh` installs a fixture plugin through Composer into an application created from the skeleton and requests its route with a cold and a warm route cache. Mark Redis and S3 adapters, tracing, metrics, MFA, passkeys and compliance APIs with `@experimental`. These APIs can change in 1.x. Keep Predis optional for consumers and test the adapters with Predis ^3.8.
