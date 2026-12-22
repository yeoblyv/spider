---
id: spec.plugin-architecture
title: Plugin System Architecture RFC
slug: /spec/plugin-architecture
category: Specification
since: 1.0.0
status: draft
---

# RFC: Spider Plugin System Architecture

**Status:** partly implemented. Spider 1.0 ships the plugin contract, runtime Composer discovery and PSR-14 event dispatching (section 0 below); everything else on this page is design for 1.x and may change.
**Audience:** Spider maintainers, plugin authors
**Scope:** how the plugin system is built on Composer and the PSR interfaces, and how it can later grow to explicit plugin lists, drop-in plugins and Laravel or Symfony adapters while staying flexible.

---

## TL;DR

The plugin system is built **on top of Composer**, not alongside it. Composer remains the single compatibility layer with the wider library ecosystem; Spider adds a thin layer on top of it for plugin discovery, registration, and lifecycle. Every plugin implements a single `PluginInterface` contract and is run by a shared `PluginManager`. Spider 1.0 has one plugin source, installed Composer packages; further sources (an explicit list in config, a drop-in folder) and adapters for other ecosystems (a Laravel service provider, a Symfony bundle) are 1.x work. PSR-11 (container) and PSR-14 (events) provide the decoupling.

The core idea: **one contract, many sources and adapters**. A plugin author picks their level of integration instead of paying for the maximum.

---

## 0. What 1.0 ships

| Piece | In 1.0 |
|---|---|
| Contract | `Spider\Plugin\PluginInterface` with `register()` and `boot()`, both taking `Spider\Container\ContainerInterface` |
| Discovery | `Spider\Plugin\ComposerPluginDiscovery`: installed packages of type `spider-plugin`, read from `vendor/composer/installed.php` at runtime (Composer 2.1 or later, `composer-runtime-api` ^2.1); the entry class is `extra.spider.plugin` in the package's composer.json; plugins are ordered by package name |
| Lifecycle | `Spider\Plugin\PluginManager`: `register()` on every plugin, then `boot()` on every plugin |
| Events | `Spider\Event\EventDispatcher` and `Spider\Event\ListenerProvider`, implementing PSR-14 (`psr/event-dispatcher`) |
| Wiring | The application skeleton discovers plugins on every boot, registers them before its own bindings (which win on the same id) and boots them last; plugin routes are included in `route:cache` |
| Template | `skeleton/spider-plugin/` and the [plugin tutorial](./extending/plugin-tutorial.md) |

Plugins are trusted code: installing a `spider-plugin` package runs it on every request and console command with full access to the container. 1.0 draws the core-to-plugin trust boundary at the decision to install a package; it has no sandbox or permission model.

Everything else on this page is 1.x work and is marked as such: `PluginManifest`, `requires`/`provides` and dependency ordering, `ConfigDiscovery`, drop-in plugins, Laravel and Symfony adapters, a compiled discovery manifest, the `plugin:*` commands, console commands and migrations contributed by plugins, the extension registries other than `RouteCollection` and `ListenerProvider`, framework lifecycle events, and a dev-mode check of the register/boot split.

---

## 1. Before 1.0

### 1.1 How it worked

Plugins were wired in with a single line in `index.php`, via an autoloader registered under an empty prefix:

```php
$loader->addNamespace('', __DIR__ . '/Private/Plugins');
```

The semantics: "any class with no recognized prefix is looked up under `Private/Plugins/<Class>.php`." There was no contract, no discovery, no load order, and no service registration: a plugin "existed" only if something happened to reference its class.

### 1.2 Problems

| Problem | Consequence |
|---|---|
| The empty-prefix autoloader was isolated from `vendor/` | A plugin could not use any library from Packagist |
| No plugin contract | It was unclear what a "plugin" even was, how to initialize it, or in what order |
| No discovery | Plugins could not be found automatically, or enabled/disabled |
| No service-registration standard | A plugin could not extend the container, routes, middleware, or CLI |
| The empty prefix conflicted with PSR-4 | Name collisions, unpredictable class resolution |
| No versioning or dependency handling | Diamond dependencies were unmanageable; updates were risky |
| No interop with PSR/Laravel/Symfony | Existing ecosystem components could not be reused |

**Conclusion:** the mechanism was not a plugin system, only an autoloading extension point. It was removed together with `Private/Plugins` before 1.0 and replaced by the design below.

---

## 2. Target architecture

### 2.1 Principles

1. **Composer is the foundation.** Everything to do with dependencies and autoloading external code is Composer's job. Spider does not duplicate it.
2. **One contract, many sources.** `PluginInterface` is the single entry point; further discovery sources plug in beside Composer (Strategy pattern, 1.x).
3. **Graduated integration.** A plugin can be a trivial, dependency-free drop-in (1.x), or a full Composer package with a service provider; the author's choice.
4. **PSR as the inter-component language.** PSR-11 for the container, PSR-14 for events, PSR-4 for autoloading, and PSR-3/7/15 where useful.
5. **Explicit dependencies, no global state.** Plugins receive the container; they don't reach for singletons.
6. **Cheap in production.** In 1.0 discovery reads only Composer's own install record and each plugin's composer.json. A compiled manifest that removes even that is 1.x work (2.11).

### 2.2 Layers

```mermaid
flowchart TD
    subgraph Sources["Discovery sources (Strategy)"]
        A[ComposerPluginDiscovery<br/>type: spider-plugin, 1.0]
        B[ConfigDiscovery<br/>explicit list in config, 1.x]
        C[PathDiscovery<br/>drop-in plugins/ folder, 1.x]
    end
    subgraph Adapters["Ecosystem adapters, 1.x"]
        D[LaravelServiceProviderAdapter]
        E[SymfonyBundleAdapter]
        F[PSR-14 EventSubscriber]
    end
    Sources --> M[PluginManager]
    Adapters --> M
    M -->|1.0: package-name order; 1.x: sort by requires| R[register: container bindings]
    R --> Boot[boot: routes, listeners; 1.x: middleware, CLI]
    Boot --> App[(Spider Kernel)]
    M -.1.x: compile.-> Cache[(compiled manifest in the app cache)]
```

### 2.3 Core contract

The contract deliberately mirrors Laravel's `register()`/`boot()`; this makes adapting an existing provider close to mechanical. This is the interface 1.0 ships:

```php
namespace Spider\Plugin;

use Spider\Container\ContainerInterface;

interface PluginInterface
{
    /**
     * Register phase: only register factories/bindings into the
     * container. Nothing may be resolved here: not every plugin has
     * registered yet.
     */
    public function register(ContainerInterface $container): void;

    /**
     * Boot phase: everything else (routes and event listeners in 1.0).
     * The container is fully assembled by this point.
     */
    public function boot(ContainerInterface $container): void;
}
```

Planned for 1.x: metadata kept separate from the executable class, so it can be read without loading any code. 1.0 reads only the entry class name, from `extra.spider.plugin`.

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

Done before 1.0. `Spider\Container\ContainerInterface` extends `Psr\Container\ContainerInterface` and adds `set()`, `tag()`, `tagged()` and `whenFor()`; `Spider\Container\Container` implements it and throws the PSR-11 exceptions. A plugin receives `Spider\Container\ContainerInterface`, because `register()` needs `set()`, which PSR-11 does not define. Plugin code that only resolves services can depend on PSR-11 alone.

### 2.5 Discovery as a Strategy (1.x)

In 1.0, `ComposerPluginDiscovery` is the only source and `PluginManager` takes the plugin objects themselves:

```php
$plugins = new PluginManager(ComposerPluginDiscovery::fromVendorDir($vendorDir)->discover());
```

For 1.x, each source implements a shared interface and returns a list of manifests. Sources are independent and composable.

```php
namespace Spider\Plugin\Discovery;

use Spider\Plugin\PluginManifest;

interface DiscoveryInterface
{
    /** @return PluginManifest[] */
    public function discover(): array;
}
```

Three planned sources:

- **`ComposerDiscovery`**: installed packages of type `spider-plugin` (see 2.6); in 1.0 this is `ComposerPluginDiscovery`.
- **`ConfigDiscovery`**: an explicit list of classes in the application's config. The equivalent of Laravel's `config/app.php` providers or Symfony's `config/bundles.php`. Full control, no "magic" auto-wiring.
- **`PathDiscovery`**: scans the `plugins/` folder for drop-in plugins (see 2.9).

### 2.6 Auto-discovery via Composer

The model mirrors Laravel Package Discovery and Symfony Flex: a package declares itself a plugin in `composer.json`, and the framework finds it with no manual registration.

The plugin's `composer.json` in 1.0:

```json
{
    "name": "acme/blog",
    "type": "spider-plugin",
    "require": { "php": ">=8.3", "yeoblyv/spider": "^1.0" },
    "autoload": { "psr-4": { "Acme\\Blog\\": "src/" } },
    "extra": {
        "spider": {
            "plugin": "Acme\\Blog\\BlogPlugin"
        }
    }
}
```

`extra.spider.requires` and `extra.spider.provides` are planned for 1.x.

Two ways to read this, from simplest to fastest:

**(a) At runtime, from Composer's install record** (what 1.0 does). The application passes its vendor directory to `ComposerPluginDiscovery::fromVendorDir()`, which reads the array in `vendor/composer/installed.php`. Composer 2.1 and later write each package's `type` and `install_path` there. Discovery keeps the packages of type `spider-plugin`, skips replaced, provided and metapackages (they have no install path), sorts by package name, reads `extra.spider.plugin` from each package's composer.json and checks every entry class before it instantiates any. It does not use `Composer\InstalledVersions`, whose state is process-global; the application supplies the path instead (ADR-0004).

**(b) A compiled manifest (future work, not part of 1.0).** A small Composer plugin (`type: composer-plugin`) would subscribe to the `post-autoload-dump` event, scan installed packages once, and write the ready-made manifest array, which removes the composer.json reads at runtime; this is Laravel's `PackageManifest` model. Because nothing writes into `vendor/` (ADR-0004), such a manifest would live in the application's cache directory.

> Important: this does **not** require changing where packages live; like Laravel, Spider only reads metadata. A custom installer (`composer/installers`) is only needed if a plugin requires a non-standard install path.

### 2.7 Extension points (capabilities)

A plugin never does anything "magically": it pulls typed registries out of the container and adds to them. This keeps extensibility explicit and testable.

```php
final class BlogPlugin implements PluginInterface
{
    public function register(ContainerInterface $c): void
    {
        // bindings only
        $c->set(PostRepository::class, fn ($c) => new PostRepository($c->get(DatabaseInterface::class)));
    }

    public function boot(ContainerInterface $c): void
    {
        // routes (1.0)
        $c->get(RouteCollection::class)->add(
            Route::controller(HttpMethod::GET, '/blog', BlogController::class, 'index')
        );
        // events, PSR-14 (1.0)
        $c->get(ListenerProvider::class)->listen(UserRegistered::class, [$this, 'onUserRegistered']);
        // middleware, CLI commands, config parsers, views, migrations (1.x)
        $c->get(MiddlewareStack::class)->push(new BlogCacheMiddleware());
        $c->get(CommandRegistry::class)->add(new PublishScheduledCommand());
        $c->get(ConfigParserRegistry::class)->add(new TomlParser());
        $c->get(ViewFinder::class)->addNamespace('blog', __DIR__ . '/../views');
        $c->get(MigrationRegistry::class)->addPath(__DIR__ . '/../migrations');
    }
}
```

The 1.0 extension points are `RouteCollection` and the PSR-14 `ListenerProvider`. The planned base set adds `MiddlewareStack`, `CommandRegistry`, `ConfigParserRegistry`, `ViewFinder` and plugin migrations through `MigrationRegistry`. The list is open: new capabilities can be added without breaking the `PluginInterface` contract.

Plugin routes use `HttpMethod` enum cases. `Route` is immutable: to add route-specific middleware, pass the value returned by `withMiddleware()` to `RouteCollection::add()` instead of discarding it. Matching a request returns a `RouteMatch` with parameters for that request; the registered route stays unchanged.

### 2.8 Adapters for other ecosystems (1.x)

Compatibility with Laravel and Symfony is to be achieved through **adapters**, not by embedding their cores. An adapter wraps a foreign object as a `PluginInterface`.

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

The limitation is stated honestly: a subset tied to `Illuminate\Contracts\Container` is supported. A provider that uses Laravel facades or its full core will need more bridging; this is documented as a "compatibility level," not "full Laravel emulation."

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

**The PSR world.** No dedicated adapter is needed: the container is PSR-11, events are PSR-14, and autoloading is PSR-4, so components written "for PSR" plug in directly. This is the cheapest and most portable path, and it is the one promoted as recommended.

### 2.9 Drop-in plugins (1.x)

For simple cases with no external dependencies: a folder you drop in and it works (the WordPress style). A plugin would live at `plugins/acme-hello/` and carry a manifest:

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

`PathDiscovery` would read the manifest, register a PSR-4 namespace with the **same class loader Composer itself uses** (`$classLoader->addPsr4()`), then instantiate the `entry` class. So a drop-in plugin reuses Composer's own autoloading rather than a hand-rolled one.

Honest limitations of drop-ins, worth documenting:

- A plugin must bring its own external dependencies (its own `vendor/`), which leads to duplication and version-conflict risk. Recommendation: either stay dependency-free, or use prefixing (php-scoper) for isolation.
- Composer performs no version resolution between drop-in plugins at all.

Drop-in is a convenience mode, not a replacement for the Composer path.

### 2.10 Dependency and version resolution (the reality)

A hard limit needs to be stated plainly: **Composer holds exactly one version of each package for the whole application**. If plugin A requires `monolog ^2` and plugin B requires `^3`, they cannot both be installed at once (a "diamond dependency"). Laravel and Symfony live with this; Spider cannot work around it while staying compatible.

What we do:
- In 1.0, plugins load in package-name order. Because every plugin registers before any plugin boots, a plugin can use services of another plugin at boot whatever their order. A topological sort by `requires` (with a clear, fail-fast error on a cycle) is 1.x work.
- Version conflicts are resolved by Composer at `composer require` time, i.e. before runtime, which is the correct place for it.
- For hard-isolation scenarios (e.g. a marketplace of third-party plugins), optional prefixing via php-scoper is a separate, heavyweight mode, not the default.

### 2.11 Caching and compilation for production (1.x)

Not part of 1.0: discovery reads `vendor/composer/installed.php` and each plugin's composer.json on every boot. In 1.x, discovery and dependency ordering may run once and compile to a manifest in the application's cache directory (for example `Private/Cache/plugins.php`), never under `vendor/`. Planned CLI commands:

```
spider plugin:list            # what was discovered, and in what order
spider plugin:cache           # compile the manifest
spider plugin:clear           # clear the cache (dev)
```

With such a cache enabled in production, there would be no `installed.php` or composer.json reading at runtime at all.

### 2.12 Final compatibility matrix

| Model | Mechanism in Spider | Level | Available |
|---|---|---|---|
| Composer / Packagist | `ComposerPluginDiscovery` + `type: spider-plugin` + `extra.spider.plugin` | Full, recommended | 1.0 |
| Explicit registration (Laravel `providers`, Symfony `bundles.php`) | `ConfigDiscovery` | Full | 1.x |
| Laravel service provider | `LaravelServiceProviderAdapter` | Subset (Illuminate Container) | 1.x |
| Symfony bundle | `SymfonyBundleAdapter` | Subset (services + extension) | 1.x |
| PSR-11 / PSR-14 / PSR-4 components | Native, no adapter | Full | 1.0 |
| Drop-in (WordPress style) | `PathDiscovery` + `plugin.json` | Full, for dependency-free plugins | 1.x |

---

## 3. How to get there

The plan is broken into increments, each independently valuable.

### Step 0: prerequisites (done)
- Package the core as Composer (`yeoblyv/spider`), PSR-4 autoloading via Composer.
- The container implements PSR-11.
- Remove the empty-prefix autoloader and `Private/Plugins`.

### Step 1: contracts and manager (1.0, partly)
- Shipped: `PluginInterface`, `PluginManager` (register, then boot), the PSR-14 `EventDispatcher` and `ListenerProvider`; `RouteCollection` is the route extension point.
- 1.x: `PluginManifest`, ordering by `requires`, and the registries `MiddlewareStack`, `CommandRegistry`, `ConfigParserRegistry` and `ViewFinder`.

### Step 2: Composer discovery (1.0)
- Shipped: `ComposerPluginDiscovery` over `vendor/composer/installed.php`, the `spider-plugin` type and the `extra.spider.plugin` key, documented for plugin authors.

### Step 3: explicit and drop-in sources (1.x)
- `ConfigDiscovery` (a list in the application's config).
- `PathDiscovery` + the `plugin.json` format + PSR-4 registration with Composer's class loader.

### Step 4: ecosystem adapters (1.x)
- `LaravelServiceProviderAdapter` (first, since its contract is the cheapest match).
- `SymfonyBundleAdapter` (subset: services + extension).
- Document the compatibility boundaries explicitly.

### Step 5: performance and DevX (1.x)
- A compiled discovery manifest in the application's cache directory, written on `post-autoload-dump`; nothing is written into `vendor/`.
- CLI: `plugin:list`, `plugin:cache`, `plugin:clear`, a `make:plugin` generator; console commands and migrations contributed by plugins.
- Production caching.

### Step 6: ecosystem materials
- Shipped in 1.0: the plugin template (`skeleton/spider-plugin/`) and the [plugin tutorial](./extending/plugin-tutorial.md).
- 1.x: a capability reference and a prefixing guide (php-scoper) for isolated plugins.

### Backward compatibility
None is needed: the contract-less classes under `Private/Plugins` and their empty-prefix autoloader were removed before 1.0, with no compatibility source.

---

## 4. Open questions and default decisions

- **Is auto-discovery on by default?** Yes. An option to "freeze" the list (`ConfigDiscovery`) for production determinism, like Laravel's `dont-discover`, is 1.x.
- **Is PSR-14 mandatory for the event model?** Yes, as the contract; the implementation is Spider's own, lightweight one (`Spider\Event\EventDispatcher`).
- **Is the register/boot split strictly enforced?** It is documented in 1.0, not checked. A dev-mode check that fails fast when `register()` resolves a service is 1.x.
- **Version isolation for a marketplace?** Out of scope for the default, for now; documented as an optional php-scoper-based mode.

---

## Appendix A. A complete minimal plugin (the Composer path)

```
acme-blog/
|-- composer.json
|-- src/
|   |-- BlogPlugin.php
|   |-- BlogController.php
|   `-- PostRepository.php
`-- tests/
```

```php
// src/BlogPlugin.php
namespace Acme\Blog;

use Spider\Container\ContainerInterface;
use Spider\Database\DatabaseInterface;
use Spider\Http\HttpMethod;
use Spider\Plugin\PluginInterface;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;

final class BlogPlugin implements PluginInterface
{
    public function register(ContainerInterface $container): void
    {
        $container->set(PostRepository::class, fn ($c) => new PostRepository($c->get(DatabaseInterface::class)));
    }

    public function boot(ContainerInterface $container): void
    {
        $container->get(RouteCollection::class)->add(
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
| Packagist/Composer compatibility | 2.1, 2.6, 3 (steps 2, 5) |
| The Laravel model | 2.7 (register/boot), 2.8 (adapter) |
| The Symfony model | 2.5 (`bundles.php` ~ ConfigDiscovery), 2.8 (adapter) |
| The PSR world | 2.4 (PSR-11), 2.7 (PSR-14), native support |
| Drop-in plugins | 2.9 |
| Multiple mechanisms + flexibility | 2.5 (Strategy sources), 2.12 (matrix) |
| Situation before 1.0 | 1 |
| What it should become | 2 |
| Path to get there | 3 |
