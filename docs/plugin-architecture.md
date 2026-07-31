---
id: spec.plugin-architecture
title: Plugin System Architecture RFC
slug: /spec/plugin-architecture
category: Specification
since: 1.0.0
status: draft
---

# RFC: Архитектура системы плагинов Spider

**Статус:** черновик для обсуждения
**Аудитория:** мейнтейнеры Spider, авторы плагинов
**Область:** как перепроектировать систему плагинов так, чтобы она была совместима с Composer/Packagist, моделями Laravel и Symfony, PSR-миром и drop-in плагинами — оставаясь при этом гибкой.

---

## TL;DR

Плагин-система строится **поверх Composer**, а не рядом с ним. Composer остаётся единственным слоем совместимости со «всем миром» библиотек; Spider добавляет над ним тонкий, но гибкий слой обнаружения (discovery), регистрации и жизненного цикла плагинов. Источников плагинов несколько (Composer-пакеты, явный список в конфиге, drop-in папка), они подключаются через единый контракт `PluginInterface` и общий `PluginManager`. Для чужих экосистем предусмотрены адаптеры (Laravel Service Provider, Symfony Bundle), а для развязки — PSR-11 (контейнер) и PSR-14 (события).

Ключевая идея: **один контракт, много источников и адаптеров**. Автор плагина выбирает уровень интеграции, а не платит за максимальный.

---

## 1. Текущая ситуация (As-Is)

### 1.1 Как сейчас

Плагины подключаются одной строкой в `index.php` через автозагрузчик с пустым префиксом:

```php
$loader->addNamespace('', __DIR__ . '/Private/Plugins');
```

Семантика: «любой класс без известного префикса ищи в `Private/Plugins/<Class>.php`». Никакого контракта, обнаружения, порядка загрузки или регистрации сервисов не существует — плагин «есть», если его класс случайно кто-то затребовал.

### 1.2 Проблемы

| Проблема | Последствие |
|---|---|
| Автозагрузчик с пустым префиксом изолирован от `vendor/` | Плагин не может использовать ни одну библиотеку с Packagist |
| Нет контракта плагина | Непонятно, что такое «плагин», как его инициализировать и в каком порядке |
| Нет discovery | Плагины нельзя ни найти автоматически, ни включать/выключать |
| Нет стандарта регистрации сервисов | Плагин не может расширить контейнер, роуты, middleware, CLI |
| Пустой префикс конфликтует с PSR-4 | Коллизии имён, непредсказуемое разрешение классов |
| Нет версионирования и зависимостей | «Diamond dependency» неуправляем, обновления опасны |
| Нет interop с PSR/Laravel/Symfony | Готовые компоненты экосистемы переиспользовать нельзя |

**Вывод:** нынешний механизм — это не система плагинов, а точка расширения автозагрузки. Его нужно заменить, а не достраивать.

---

## 2. Целевая архитектура (To-Be)

### 2.1 Принципы

1. **Composer — фундамент.** Всё, что касается зависимостей и автозагрузки внешнего кода, делает Composer. Spider его не дублирует.
2. **Один контракт, много источников.** `PluginInterface` — единая точка входа; источников обнаружения несколько и они подключаемы (Strategy).
3. **Градация интеграции.** Плагин может быть тривиальным drop-in без зависимостей или полноценным Composer-пакетом с сервис-провайдером — по выбору автора.
4. **PSR как язык межкомпонентного общения.** PSR-11 для контейнера, PSR-14 для событий, PSR-4 для автозагрузки, при желании PSR-3/7/15.
5. **Явные зависимости, без глобального состояния.** Плагины получают контейнер, а не тянут синглтоны.
6. **Дёшево в проде.** Обнаружение компилируется в кэш-манифест; в рантайме — ноль сканирования.

### 2.2 Слои

```mermaid
flowchart TD
    subgraph Sources["Источники обнаружения (Strategy)"]
        A[ComposerDiscovery<br/>type: spider-plugin]
        B[ConfigDiscovery<br/>явный список в конфиге]
        C[PathDiscovery<br/>drop-in папка plugins/]
    end
    subgraph Adapters["Адаптеры экосистем"]
        D[LaravelServiceProviderAdapter]
        E[SymfonyBundleAdapter]
        F[PSR-14 EventSubscriber]
    end
    Sources --> M[PluginManager]
    Adapters --> M
    M -->|topological sort по requires| R[register: биндинги в контейнер]
    R --> Boot[boot: роуты, middleware, слушатели, CLI]
    Boot --> App[(Spider Kernel)]
    M -.compile.-> Cache[(vendor/spider/plugins.php)]
```

### 2.3 Ядро контрактов

Контракт намеренно повторяет `register()/boot()` из Laravel — это делает адаптацию чужих провайдеров тривиальной.

```php
namespace Spider\Plugin;

use Psr\Container\ContainerInterface;

interface PluginInterface
{
    /**
     * Фаза register: только регистрация фабрик/биндингов в контейнер.
     * Здесь НЕЛЬЗЯ ничего резолвить — не все плагины ещё зарегистрированы.
     */
    public function register(ContainerInterface $c): void;

    /**
     * Фаза boot: всё остальное — роуты, middleware, слушатели событий,
     * CLI-команды, миграции. Контейнер уже полностью собран.
     */
    public function boot(ContainerInterface $c): void;
}
```

Метаданные держим отдельно от исполняемого класса, чтобы их можно было прочитать без загрузки кода:

```php
namespace Spider\Plugin;

final class PluginManifest
{
    public function __construct(
        public readonly string $name,        // "acme/blog"
        public readonly string $version,     // "1.2.0"
        public readonly string $entryClass,  // "Acme\Blog\BlogPlugin"
        /** @var string[] имена плагинов, которые должны грузиться раньше */
        public readonly array $requires = [],
        /** @var string[] возможности, которые плагин предоставляет */
        public readonly array $provides = [],
        public readonly bool $enabled = true,
    ) {}
}
```

### 2.4 Контейнер: PSR-11

Существующий `Spider\Container\Container` дорабатывается до реализации `Psr\Container\ContainerInterface` (методы `get()`/`has()` уже есть — нужно лишь бросать PSR-исключения `NotFoundExceptionInterface`/`ContainerExceptionInterface`). После этого любой плагин, зависящий от PSR-11, работает без адаптера.

```php
final class Container implements \Psr\Container\ContainerInterface, ContainerInterface
{
    public function get(string $id): mixed { /* + throw NotFoundExceptionInterface */ }
    public function has(string $id): bool  { /* ... */ }
    // set(), автowiring — как расширение
}
```

### 2.5 Discovery как Strategy

Каждый источник реализует общий интерфейс и возвращает список манифестов. Источники независимы и складываются.

```php
namespace Spider\Plugin\Discovery;

use Spider\Plugin\PluginManifest;

interface DiscoveryInterface
{
    /** @return PluginManifest[] */
    public function discover(): array;
}
```

Три источника из коробки:

- **`ComposerDiscovery`** — читает установленные пакеты типа `spider-plugin` (см. 2.6).
- **`ConfigDiscovery`** — явный список классов в конфиге приложения. Аналог `config/app.php → providers` в Laravel и `config/bundles.php` в Symfony. Полный контроль, никакого «магического» автоподключения.
- **`PathDiscovery`** — сканирует папку `plugins/` на предмет drop-in плагинов (см. 2.9).

```php
$manager = new PluginManager([
    new ComposerDiscovery(),                        // Packagist-пакеты
    new ConfigDiscovery($config->get('plugins')),   // явный список
    new PathDiscovery($paths->getBasePath('plugins')), // drop-in
]);
```

### 2.6 Auto-discovery через Composer

Модель повторяет Laravel Package Discovery и Symfony Flex: пакет объявляет себя плагином в `composer.json`, а фреймворк находит его без ручной регистрации.

`composer.json` плагина:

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

Два способа прочитать это — от самого простого к самому быстрому:

**(а) Рантайм через Composer InstalledVersions** (Composer ≥ 2.1, ничего дополнительно ставить не нужно):

```php
use Composer\InstalledVersions;

final class ComposerDiscovery implements DiscoveryInterface
{
    public function discover(): array
    {
        $out = [];
        foreach (InstalledVersions::getInstalledPackagesByType('spider-plugin') as $pkg) {
            $meta = $this->readExtra($pkg); // из vendor/composer/installed.json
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

**(б) Скомпилированный манифест** для прода. Небольшой Composer-плагин (`type: composer-plugin`) подписывается на событие `post-autoload-dump`, один раз сканирует установленные пакеты и пишет `vendor/spider/plugins.php` с готовым массивом манифестов. В рантайме сканирования нет вообще — это модель Laravel `PackageManifest`.

> Важно: относительно кода **менять расположение пакетов не нужно** — как и Laravel, мы лишь читаем метаданные. Custom installer (`composer/installers`) подключается только если плагину нужен особый путь установки.

### 2.7 Точки расширения (capabilities)

Плагин ничего не делает «магически» — он берёт из контейнера типизированные реестры и дополняет их. Так расширяемость остаётся явной и тестируемой.

```php
final class BlogPlugin implements PluginInterface
{
    public function register(ContainerInterface $c): void
    {
        // только биндинги
        $c->set(PostRepository::class, fn($c) => new PostRepository($c->get(DB::class)));
    }

    public function boot(ContainerInterface $c): void
    {
        // роуты
        $c->get(RouteCollection::class)->add(
            Route::controller(HttpMethod::GET, '/blog', BlogController::class, 'index')
        );
        // middleware
        $c->get(MiddlewareStack::class)->push(new BlogCacheMiddleware());
        // CLI-команды
        $c->get(CommandRegistry::class)->add(new PublishScheduledCommand());
        // парсер конфигов (реш. 2 из роадмапа — расширяемость форматов)
        $c->get(ConfigParserRegistry::class)->add(new TomlParser());
        // события (PSR-14)
        $c->get(EventDispatcherInterface::class)->listen(UserRegistered::class, [$this, 'onUserRegistered']);
        // вьюхи и миграции
        $c->get(ViewFinder::class)->addNamespace('blog', __DIR__.'/../views');
        $c->get(MigrationRegistry::class)->addPath(__DIR__.'/../migrations');
    }
}
```

Базовый набор реестров-точек расширения: `RouteCollection`, `MiddlewareStack`, `CommandRegistry`, `ConfigParserRegistry`, `EventDispatcherInterface` (PSR-14), `ViewFinder`, `MigrationRegistry`. Список открыт — новые capability добавляются, не ломая контракт `PluginInterface`.

### 2.8 Адаптеры чужих экосистем

Совместимость с Laravel и Symfony достигается **адаптерами**, а не встраиванием их ядер. Адаптер приводит чужой объект к `PluginInterface`.

**Laravel Service Provider.** Контракт почти идентичен (`register`/`boot`), поэтому адаптер тонкий:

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

Ограничение честное: поддерживается подмножество, завязанное на `Illuminate\Contracts\Container`. Провайдеры, использующие фасады или ядро Laravel целиком, потребуют больше «моста» — это документируется как «уровень совместимости», а не «полная эмуляция Laravel».

**Symfony Bundle.** Сложнее из-за DI-компилятора Symfony (Extension + CompilerPass). Реалистичный охват — поддержать bundle как поставщика сервисов через его `Extension`, скомпилировав определения в наш контейнер на этапе сборки:

```php
final class SymfonyBundleAdapter implements PluginInterface
{
    public function register(ContainerInterface $c): void
    {
        $bundle = new ($this->bundleClass)();
        $ext = $bundle->getContainerExtension();      // грузим определения сервисов
        // компилируем в наш контейнер через мост SymfonyDefinitions -> Spider factories
    }
    public function boot(ContainerInterface $c): void { /* bundle->boot() */ }
}
```

Здесь тоже поддерживается подмножество (сервисы + расширение конфигурации); полный compiler-pass pipeline Symfony не воспроизводится. Это нормально и явно оговаривается.

**PSR-мир.** Отдельного адаптера не требует: если контейнер — PSR-11, события — PSR-14, автозагрузка — PSR-4, то компоненты, написанные «под PSR», подключаются напрямую. Это самый дешёвый и самый переносимый путь, и его стоит продвигать как рекомендуемый.

### 2.9 Drop-in плагины

Для простых случаев без внешних зависимостей — папка, которую «кинул и работает» (стиль WordPress). Плагин лежит в `plugins/acme-hello/` и несёт манифест:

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

`PathDiscovery` читает манифест, регистрирует PSR-4-неймспейс во **встроенном ClassLoader** (том же, что использует Composer — `$classLoader->addPsr4()`), затем создаёт `entry`-класс. То есть drop-in переиспользует Composer-автозагрузку, а не самописную.

Честные ограничения drop-in, которые надо задокументировать:

- Внешние зависимости плагин обязан везти сам (свой `vendor/`), что ведёт к дублированию и риску конфликтов версий. Рекомендация — либо без зависимостей, либо префиксинг (php-scoper) для изоляции.
- Никакого разрешения версий между drop-in плагинами Composer не делает.

Drop-in — это режим удобства, а не замена Composer-пути.

### 2.10 Разрешение зависимостей и версий (реальность)

Нужно прямо зафиксировать предел: **Composer держит ровно одну версию каждого пакета на всё приложение**. Если плагин A требует `monolog ^2`, а плагин B — `^3`, одновременно они не встанут («diamond dependency»). С этим живут Laravel и Symfony; Spider не может это обойти, оставаясь совместимым.

Что делаем:
- Порядок загрузки плагинов — топологическая сортировка по `requires` (обнаружение циклов → внятная ошибка, fail-fast).
- Конфликты версий разрешает Composer на этапе `composer require` — то есть до рантайма, что правильно.
- Для сценариев жёсткой изоляции (например, маркетплейс сторонних плагинов) — опциональный префиксинг через php-scoper, но это отдельный тяжёлый режим, а не дефолт.

### 2.11 Кэш и компиляция для прода

Обнаружение и топологическая сортировка выполняются один раз и компилируются в `vendor/spider/plugins.php` (или `storage/cache/plugins.php` для drop-in). CLI-команды:

```
spider plugin:list            # что обнаружено и в каком порядке
spider plugin:cache           # скомпилировать манифест
spider plugin:clear           # сбросить кэш (dev)
```

В проде включён кэш → сканирования файловой системы и `installed.json` в рантайме нет.

### 2.12 Итоговая матрица совместимости

| Модель | Механизм в Spider | Уровень |
|---|---|---|
| Composer / Packagist | `ComposerDiscovery` + `type: spider-plugin` + `extra.spider` | Полный, рекомендуемый |
| Явная регистрация (Laravel `providers`, Symfony `bundles.php`) | `ConfigDiscovery` | Полный |
| Laravel Service Provider | `LaravelServiceProviderAdapter` | Подмножество (Illuminate Container) |
| Symfony Bundle | `SymfonyBundleAdapter` | Подмножество (сервисы + extension) |
| PSR-11 / PSR-14 / PSR-4 компоненты | Нативно, без адаптера | Полный |
| Drop-in (WordPress-стиль) | `PathDiscovery` + `plugin.json` | Полный для плагинов без внешних зависимостей |

---

## 3. Как этого добиться (миграция)

План согласован с фазами роадмапа (см. `Spider_Roadmap_v2.pdf`, Фаза 3 — DevX и плагины) и разбит на инкременты, каждый из которых самостоятельно ценен.

### Шаг 0 — предпосылки (Фазы 1–2 роадмапа)
- Composer-упаковка ядра (`spider/framework`), PSR-4 автозагрузка через Composer.
- Контейнер реализует PSR-11.
- **Удалить** автозагрузчик с пустым префиксом из `index.php` — это прямой конфликт с новой моделью.

### Шаг 1 — контракты и менеджер
- Ввести `PluginInterface`, `PluginManifest`, `PluginManager` (register → topological sort → boot).
- Ввести базовые реестры точек расширения (`RouteCollection` уже есть; добавить `MiddlewareStack`, `CommandRegistry`, `ConfigParserRegistry`, `EventDispatcher` PSR-14, `ViewFinder`, `MigrationRegistry`).

### Шаг 2 — Composer discovery
- `ComposerDiscovery` через `InstalledVersions` (рантайм-вариант, минимальный).
- Определить тип `spider-plugin` и схему `extra.spider` в документации для авторов.

### Шаг 3 — явный и drop-in источники
- `ConfigDiscovery` (список в конфиге приложения).
- `PathDiscovery` + формат `plugin.json` + регистрация PSR-4 в Composer ClassLoader.

### Шаг 4 — адаптеры экосистем
- `LaravelServiceProviderAdapter` (сначала — как самый дешёвый по сходству контракта).
- `SymfonyBundleAdapter` (подмножество: сервисы + extension).
- Документировать явные границы совместимости.

### Шаг 5 — производительность и DevX
- Composer-плагин, компилирующий `vendor/spider/plugins.php` на `post-autoload-dump`.
- CLI: `plugin:list`, `plugin:cache`, `plugin:clear`, генератор `make:plugin`.
- Кэширование в проде.

### Шаг 6 — экосистемные материалы
- Официальный шаблон плагина (skeleton-репозиторий).
- Туториал «свой первый плагин» + справочник capability.
- Гайд по префиксингу (php-scoper) для изолированных плагинов.

### Обратная совместимость
Старые «плагины» из `Private/Plugins` (классы без контракта) продолжают грузиться через временный shim-источник `LegacyPathDiscovery`, помеченный `@deprecated`, с предупреждением в логах и планом удаления в следующей мажорной версии.

---

## 4. Открытые вопросы и решения по умолчанию

- **Auto-discovery по умолчанию включён?** Да, но с возможностью «заморозить» список (`ConfigDiscovery`) для прод-детерминизма — как `dont-discover` в Laravel.
- **Событийная модель — PSR-14 обязательна?** Да как контракт; реализация — своя, лёгкая.
- **Симметрия register/boot жёсткая?** Да: резолвинг в `register()` запрещён и проверяется в dev-режиме (fail-fast с понятной ошибкой).
- **Изоляция версий для маркетплейса?** Пока out of scope дефолта; описываем как опциональный режим на php-scoper.

---

## Приложение A. Полный минимальный плагин (Composer-путь)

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

Установка для конечного пользователя — одна команда, и плагин активен благодаря auto-discovery:

```
composer require acme/blog
```

---

## Приложение B. Соответствие целям запроса

| Требование | Где закрыто |
|---|---|
| Совместимость с Packagist/Composer | §2.1, §2.6, §3 (шаг 2, 5) |
| Модель Laravel | §2.7 (register/boot), §2.8 (адаптер) |
| Модель Symfony | §2.5 (bundles.php ≈ ConfigDiscovery), §2.8 (адаптер) |
| PSR-мир | §2.4 (PSR-11), §2.7 (PSR-14), нативная поддержка |
| Drop-in плагины | §2.9 |
| Много механизмов + гибкость | §2.5 (Strategy-источники), §2.12 (матрица) |
| Текущая ситуация | §1 |
| Какой должна быть | §2 |
| Пути достижения | §3 |
