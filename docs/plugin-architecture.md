---
id: spec.plugin-architecture
title: Plugin System Architecture RFC
slug: /spec/plugin-architecture
category: Specification
since: 1.0.0
status: draft
---

# RFC: Spider Plugin System Architecture

**Status:** draft, open for discussion
**Audience:** Spider maintainers, plugin authors
**Scope:** how to redesign the plugin system so it is compatible with Composer/Packagist, the Laravel and Symfony models, the PSR world, and drop-in plugins — while staying flexible.

---

## TL;DR

The plugin system is built **on top of Composer**, not alongside it. Composer remains the single compatibility layer with the wider library ecosystem; Spider adds a thin but flexible layer on top of it for plugin discovery, registration, and lifecycle. There are several plugin sources (Composer packages, an explicit list in config, a drop-in folder); they plug into a single `PluginInterface` contract and a shared `PluginManager`. Adapters cover other ecosystems (a Laravel service provider, a Symfony bundle), and PSR-11 (container) / PSR-14 (events) provide the decoupling.

The core idea: **one contract, many sources and adapters**. A plugin author picks their level of integration instead of paying for the maximum.

---

## 1. Current situation (As-Is)

### 1.1 How it works today

Plugins are wired in with a single line in `index.php`, via an autoloader registered under an empty prefix:

```php
$loader->addNamespace('', __DIR__ . '/Private/Plugins');
```

The semantics: "any class with no recognized prefix is looked up under `Private/Plugins/<Class>.php`." There is no contract, no discovery, no load order, and no service registration — a plugin "exists" only if something happens to reference its class.

### 1.2 Problems

| Problem | Consequence |
|---|---|
| The empty-prefix autoloader is isolated from `vendor/` | A plugin cannot use any library from Packagist |
| No plugin contract | It's unclear what a "plugin" even is, how to initialize it, or in what order |
| No discovery | Plugins can't be found automatically, or enabled/disabled |
| No service-registration standard | A plugin cannot extend the container, routes, middleware, or CLI |
| The empty prefix conflicts with PSR-4 | Name collisions, unpredictable class resolution |
| No versioning or dependency handling | Diamond dependencies are unmanageable; updates are risky |
| No interop with PSR/Laravel/Symfony | Existing ecosystem components can't be reused |

**Conclusion:** the current mechanism is not a plugin system — it's an autoloading extension point. It needs to be replaced, not extended.

---

## 2. Target architecture (To-Be)

### 2.1 Principles

1. **Composer is the foundation.** Everything to do with dependencies and autoloading external code is Composer's job. Spider does not duplicate it.
2. **One contract, many sources.** `PluginInterface` is the single entry point; there are several pluggable discovery sources (Strategy pattern).
3. **Graduated integration.** A plugin can be a trivial, dependency-free drop-in, or a full Composer package with a service provider — the author's choice.
4. **PSR as the inter-component language.** PSR-11 for the container, PSR-14 for events, PSR-4 for autoloading, and PSR-3/7/15 where useful.
5. **Explicit dependencies, no global state.** Plugins receive the container; they don't reach for singletons.
6. **Cheap in production.** Discovery compiles to a cache manifest; zero scanning at runtime.

### 2.2 Layers

```mermaid
flowchart TD
    subgraph Sources["Discovery sources (Strategy)"]
        A[ComposerDiscovery<br/>type: spider-plugin]
        B[ConfigDiscovery<br/>explicit list in config]
        C[PathDiscovery<br/>drop-in plugins/ folder]
    end
    subgraph Adapters["Ecosystem adapters"]
        D[LaravelServiceProviderAdapter]
        E[SymfonyBundleAdapter]
        F[PSR-14 EventSubscriber]
    end
    Sources --> M[PluginManager]
    Adapters --> M
    M -->|topological sort by requires| R[register: container bindings]
    R --> Boot[boot: routes, middleware, listeners, CLI]
    Boot --> App[(Spider Kernel)]
    M -.compile.-> Cache[(vendor/spider/plugins.php)]
```

### 2.3 Core contract

The contract deliberately mirrors Laravel's `register()`/`boot()` — this makes adapting an existing provider close to mechanical.

```php
namespace Spider\Plugin;

use Psr\Container\ContainerInterface;

interface PluginInterface
{
    /**
     * Register phase: only register factories/bindings into the
     * container. Nothing may be resolved here — not every plugin has
     * registered yet.
     */
    public function register(ContainerInterface $c): void;

    /**
     * Boot phase: everything else — routes, middleware, event
     * listeners, CLI commands, migrations. The container is fully
     * assembled by this point.
     */
    public function boot(ContainerInterface $c): void;
}
```

Metadata is kept separate from the executable class, so it can be read without loading any code:

```php
namespace Spider\Plugin;

final class PluginManifest
{
    public function __construct(
        public readonly string $name,        // "acme/blog"
        public readonly string $version,     // "1.2.0"
        public readonly string $entryClass,  // "Acme\Blog\BlogPlugin"
        /** @var string[] Names of plugins that must load first. */
        public readonly array $requires = [],
        /** @var string[] Capabilities this plugin provides. */
        public readonly array $provides = [],
        public readonly bool $enabled = true,
    ) {}
}
```

### 2.4 Container: PSR-11

The existing `Spider\Container\Container` is extended to implement `Psr\Container\ContainerInterface` (`get()`/`has()` already exist — it just needs to throw the PSR exceptions `NotFoundExceptionInterface`/`ContainerExceptionInterface`). Once that's done, any plugin depending on PSR-11 works with no adapter at all.

```php
final class Container implements \Psr\Container\ContainerInterface, ContainerInterface
{
    public function get(string $id): mixed { /* + throw NotFoundExceptionInterface */ }
    public function has(string $id): bool  { /* ... */ }
    // set(), autowiring — as an extension beyond the PSR-11 minimum
}
```

### 2.5 Discovery as a Strategy

Each source implements a shared interface and returns a list of manifests. Sources are independent and composable.

```php
namespace Spider\Plugin\Discovery;

use Spider\Plugin\PluginManifest;

interface DiscoveryInterface
{
    /** @return PluginManifest[] */
    public function discover(): array;
}
```

Three sources out of the box:

- **`ComposerDiscovery`** — reads installed packages of type `spider-plugin` (see §2.6).
- **`ConfigDiscovery`** — an explicit list of classes in the application's config. The equivalent of Laravel's `config/app.php → providers` or Symfony's `config/bundles.php`. Full control, no "magic" auto-wiring.
- **`PathDiscovery`** — scans the `plugins/` folder for drop-in plugins (see §2.9).

```php
$manager = new PluginManager([
    new ComposerDiscovery(),                            // Packagist packages
    new ConfigDiscovery($config->get('plugins')),       // explicit list
    new PathDiscovery($paths->getBasePath('plugins')),  // drop-in
]);
```

### 2.6 Auto-discovery via Composer

The model mirrors Laravel Package Discovery and Symfony Flex: a package declares itself a plugin in `composer.json`, and the framework finds it with no manual registration.

The plugin's `composer.json`:

```json
{
    "name": "acme/blog",
    "type": "spider-plugin",
    "require": { "php": ">=8.2", "spider/framework": "^1.0" },
    "autoload": { "psr-4": { "Acme\\Blog\\": "src/" } },
    "extra": {
        "spider": {
            "entry": "Acme\\Blog\\BlogPlugin",
            "requires": ["acme/core"],
            "provides": ["blog"]
        }
    }
}
```

Two ways to read this, from simplest to fastest:

**(a) At runtime, via Composer's `InstalledVersions`** (Composer ≥ 2.1, nothing extra to install):

```php
use Composer\InstalledVersions;

final class ComposerDiscovery implements DiscoveryInterface
{
    public function discover(): array
    {
        $out = [];
        foreach (InstalledVersions::getInstalledPackagesByType('spider-plugin') as $pkg) {
            $meta = $this->readExtra($pkg); // from vendor/composer/installed.json
            $out[] = new PluginManifest(
                name: $pkg,
                version: InstalledVersions::getPrettyVersion($pkg),
                entryClass: $meta['entry'],
                requires: $meta['requires'] ?? [],
                provides: $meta['provides'] ?? [],
            );
        }
        return $out;
    }
}
```

**(b) A compiled manifest** for production. A small Composer plugin (`type: composer-plugin`) subscribes to the `post-autoload-dump` event, scans installed packages once, and writes `vendor/spider/plugins.php` with the ready-made manifest array. No scanning happens at runtime at all — this is Laravel's `PackageManifest` model.

> Important: this does **not** require changing where packages live — like Laravel, we only read metadata. A custom installer (`composer/installers`) is only needed if a plugin requires a non-standard install path.

### 2.7 Extension points (capabilities)

A plugin never does anything "magically" — it pulls typed registries out of the container and adds to them. This keeps extensibility explicit and testable.

```php
final class BlogPlugin implements PluginInterface
{
    public function register(ContainerInterface $c): void
    {
        // bindings only
        $c->set(PostRepository::class, fn($c) => new PostRepository($c->get(DB::class)));
    }

    public function boot(ContainerInterface $c): void
    {
        // routes
        $c->get(RouteCollection::class)->add(
            Route::controller(HttpMethod::GET, '/blog', BlogController::class, 'index')
        );
        // middleware
        $c->get(MiddlewareStack::class)->push(new BlogCacheMiddleware());
        // CLI commands
        $c->get(CommandRegistry::class)->add(new PublishScheduledCommand());
        // config parser (roadmap decision 2 — extensible config formats)
        $c->get(ConfigParserRegistry::class)->add(new TomlParser());
        // events (PSR-14)
        $c->get(EventDispatcherInterface::class)->listen(UserRegistered::class, [$this, 'onUserRegistered']);
        // views and migrations
        $c->get(ViewFinder::class)->addNamespace('blog', __DIR__.'/../views');
        $c->get(MigrationRegistry::class)->addPath(__DIR__.'/../migrations');
    }
}
```

The base set of extension-point registries: `RouteCollection`, `MiddlewareStack`, `CommandRegistry`, `ConfigParserRegistry`, `EventDispatcherInterface` (PSR-14), `ViewFinder`, `MigrationRegistry`. The list is open — new capabilities can be added without breaking the `PluginInterface` contract.

### 2.8 Adapters for other ecosystems

Compatibility with Laravel and Symfony is achieved through **adapters**, not by embedding their cores. An adapter wraps a foreign object as a `PluginInterface`.

**Laravel service provider.** The contract is nearly identical (`register`/`boot`), so the adapter is thin:

```php
final class LaravelServiceProviderAdapter implements PluginInterface
{
    public function __construct(private string $providerClass) {}

    public function register(ContainerInterface $c): void
    {
        $provider = new ($this->providerClass)(new IlluminateContainerBridge($c));
        if (method_exists($provider, 'register')) $provider->register();
        $this->provider = $provider;
    }
    public function boot(ContainerInterface $c): void
    {
        if (method_exists($this->provider, 'boot')) $c->call([$this->provider, 'boot']);
    }
}
```

The limitation is stated honestly: a subset tied to `Illuminate\Contracts\Container` is supported. A provider that uses Laravel facades or its full core will need more bridging — this is documented as a "compatibility level," not "full Laravel emulation."

**Symfony bundle.** Harder, because of Symfony's DI compiler (Extension + CompilerPass). A realistic scope is supporting a bundle as a service provider through its `Extension`, compiling its definitions into our own container at build time:

```php
final class SymfonyBundleAdapter implements PluginInterface
{
    public function register(ContainerInterface $c): void
    {
        $bundle = new ($this->bundleClass)();
        $ext = $bundle->getContainerExtension();      // load service definitions
        // compile into our container via a SymfonyDefinitions -> Spider factories bridge
    }
    public function boot(ContainerInterface $c): void { /* bundle->boot() */ }
}
```

Here too a subset is supported (services + config extension); Symfony's full compiler-pass pipeline is not reproduced. That's acceptable, and stated explicitly.

**The PSR world.** No dedicated adapter is needed: if the container is PSR-11, events are PSR-14, and autoloading is PSR-4, then components written "for PSR" plug in directly. This is the cheapest and most portable path, and it should be the one promoted as recommended.

### 2.9 Drop-in plugins

For simple cases with no external dependencies — a folder you drop in and it works (the WordPress style). A plugin lives at `plugins/acme-hello/` and carries a manifest:

`plugins/acme-hello/plugin.json`:

```json
{
    "name": "acme/hello",
    "version": "1.0.0",
    "entry": "Acme\\Hello\\HelloPlugin",
    "autoload": { "psr-4": { "Acme\\Hello\\": "src/" } },
    "requires": []
}
```

`PathDiscovery` reads the manifest, registers a PSR-4 namespace with the **same class loader Composer itself uses** (`$classLoader->addPsr4()`), then instantiates the `entry` class. So a drop-in plugin reuses Composer's own autoloading rather than a hand-rolled one.

Honest limitations of drop-ins, worth documenting:

- A plugin must bring its own external dependencies (its own `vendor/`), which leads to duplication and version-conflict risk. Recommendation: either stay dependency-free, or use prefixing (php-scoper) for isolation.
- Composer performs no version resolution between drop-in plugins at all.

Drop-in is a convenience mode, not a replacement for the Composer path.

### 2.10 Dependency and version resolution (the reality)

A hard limit needs to be stated plainly: **Composer holds exactly one version of each package for the whole application**. If plugin A requires `monolog ^2` and plugin B requires `^3`, they cannot both be installed at once (a "diamond dependency"). Laravel and Symfony live with this; Spider cannot work around it while staying compatible.

What we do:
- Plugin load order is a topological sort by `requires` (a detected cycle produces a clear, fail-fast error).
- Version conflicts are resolved by Composer at `composer require` time — i.e. before runtime, which is the correct place for it.
- For hard-isolation scenarios (e.g. a marketplace of third-party plugins), optional prefixing via php-scoper is available, but that's a separate, heavyweight mode, not the default.

### 2.11 Caching and compilation for production

Discovery and the topological sort run once and compile to `vendor/spider/plugins.php` (or `storage/cache/plugins.php` for drop-ins). CLI commands:

```
spider plugin:list            # what was discovered, and in what order
spider plugin:cache           # compile the manifest
spider plugin:clear           # clear the cache (dev)
```

With the cache enabled in production, there is no filesystem scanning or `installed.json` reading at runtime at all.

### 2.12 Final compatibility matrix

| Model | Mechanism in Spider | Level |
|---|---|---|
| Composer / Packagist | `ComposerDiscovery` + `type: spider-plugin` + `extra.spider` | Full, recommended |
| Explicit registration (Laravel `providers`, Symfony `bundles.php`) | `ConfigDiscovery` | Full |
| Laravel service provider | `LaravelServiceProviderAdapter` | Subset (Illuminate Container) |
| Symfony bundle | `SymfonyBundleAdapter` | Subset (services + extension) |
| PSR-11 / PSR-14 / PSR-4 components | Native, no adapter | Full |
| Drop-in (WordPress style) | `PathDiscovery` + `plugin.json` | Full, for dependency-free plugins |

---

## 3. How to get there (migration)

The plan is aligned with the project roadmap's phases (Phase 3 — DevX and plugins) and broken into increments, each independently valuable.

### Step 0 — prerequisites (roadmap Phases 1–2)
- Package the core as Composer (`spider/framework`), PSR-4 autoloading via Composer.
- The container implements PSR-11.
- **Remove** the empty-prefix autoloader from `index.php` — it directly conflicts with the new model.

### Step 1 — contracts and manager
- Introduce `PluginInterface`, `PluginManifest`, `PluginManager` (register → topological sort → boot).
- Introduce the baseline extension-point registries (`RouteCollection` already exists; add `MiddlewareStack`, `CommandRegistry`, `ConfigParserRegistry`, a PSR-14 `EventDispatcher`, `ViewFinder`, `MigrationRegistry`).

### Step 2 — Composer discovery
- `ComposerDiscovery` via `InstalledVersions` (the runtime variant, minimal).
- Define the `spider-plugin` type and the `extra.spider` schema in documentation for plugin authors.

### Step 3 — explicit and drop-in sources
- `ConfigDiscovery` (a list in the application's config).
- `PathDiscovery` + the `plugin.json` format + PSR-4 registration with Composer's class loader.

### Step 4 — ecosystem adapters
- `LaravelServiceProviderAdapter` (first, since its contract is the cheapest match).
- `SymfonyBundleAdapter` (subset: services + extension).
- Document the compatibility boundaries explicitly.

### Step 5 — performance and DevX
- A Composer plugin that compiles `vendor/spider/plugins.php` on `post-autoload-dump`.
- CLI: `plugin:list`, `plugin:cache`, `plugin:clear`, a `make:plugin` generator.
- Production caching.

### Step 6 — ecosystem materials
- An official plugin template (a skeleton repository).
- A "your first plugin" tutorial + a capability reference.
- A prefixing guide (php-scoper) for isolated plugins.

### Backward compatibility
Old-style "plugins" under `Private/Plugins` (contract-less classes) keep loading through a temporary shim source, `LegacyPathDiscovery`, marked `@deprecated`, with a log warning and a removal plan for the next major version.

---

## 4. Open questions and default decisions

- **Is auto-discovery on by default?** Yes, but with the option to "freeze" the list (`ConfigDiscovery`) for production determinism — like Laravel's `dont-discover`.
- **Is PSR-14 mandatory for the event model?** Yes, as the contract; the implementation is our own, lightweight one.
- **Is the register/boot split strictly enforced?** Yes: resolving anything inside `register()` is forbidden and checked in dev mode (fail-fast with a clear error).
- **Version isolation for a marketplace?** Out of scope for the default, for now; documented as an optional php-scoper-based mode.

---

## Appendix A. A complete minimal plugin (the Composer path)

```
acme-blog/
├── composer.json
├── src/
│   ├── BlogPlugin.php
│   ├── BlogController.php
│   └── PostRepository.php
├── views/
├── migrations/
└── tests/
```

```php
// src/BlogPlugin.php
namespace Acme\Blog;

use Spider\Plugin\PluginInterface;
use Psr\Container\ContainerInterface;
use Spider\Routing\{RouteCollection, Route};
use Spider\Http\HttpMethod;

final class BlogPlugin implements PluginInterface
{
    public function register(ContainerInterface $c): void
    {
        $c->set(PostRepository::class, fn($c) => new PostRepository($c->get('db')));
    }

    public function boot(ContainerInterface $c): void
    {
        $c->get(RouteCollection::class)->add(
            Route::controller(HttpMethod::GET, '/blog', BlogController::class, 'index')
        );
    }
}
```

Installation for the end user is a single command, and the plugin is active thanks to auto-discovery:

```
composer require acme/blog
```

---

## Appendix B. Coverage of the original requirements

| Requirement | Covered in |
|---|---|
| Packagist/Composer compatibility | §2.1, §2.6, §3 (steps 2, 5) |
| The Laravel model | §2.7 (register/boot), §2.8 (adapter) |
| The Symfony model | §2.5 (`bundles.php` ≈ ConfigDiscovery), §2.8 (adapter) |
| The PSR world | §2.4 (PSR-11), §2.7 (PSR-14), native support |
| Drop-in plugins | §2.9 |
| Multiple mechanisms + flexibility | §2.5 (Strategy sources), §2.12 (matrix) |
| Current situation | §1 |
| What it should become | §2 |
| Path to get there | §3 |
