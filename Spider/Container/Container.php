<?php

declare(strict_types=1);

namespace Spider\Container;

/**
 * PSR-11 dependency container with autowiring, tagged services, and
 * contextual bindings.
 *
 * No entry is ever shared implicitly across requests by the container
 * itself: each `Container` instance is created fresh per request (see
 * ADR-0001, docs/adr/0001-execution-model.md), so its singleton cache is
 * request-scoped, not process-scoped.
 */
final class Container implements ContainerInterface
{
    /** @var array<string, callable(self): mixed> */
    private array $factories = [];
    /** @var array<string, mixed> */
    private array $instances = [];
    /** @var array<string, bool> */
    private array $shared = [];
    /** @var array<string, string[]> */
    private array $tags = [];
    /** @var array<string, array<string, callable(self): mixed>> */
    private array $contextual = [];
    /** @var string[] Classes currently being autowired, innermost last. */
    private array $resolving = [];
    /** @var array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>> */
    private array $recipes;

    /**
     * @param array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>> $precompiledRecipes
     *        From {@see \Spider\Container\AutowiringCache::load()} — skips reflection entirely for every class it covers (roadmap §1's "compiled container").
     */
    public function __construct(array $precompiledRecipes = [])
    {
        $this->recipes = $precompiledRecipes;
    }

    public function set(string $id, callable $factory, bool $shared = true): void
    {
        $this->factories[$id] = $factory;
        $this->shared[$id] = $shared;
        unset($this->instances[$id]);
    }

    public function get(string $id): mixed
    {
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        if (isset($this->factories[$id])) {
            $obj = ($this->factories[$id])($this);
        } elseif ($this->isAutowireable($id)) {
            $obj = $this->autowire($id);
        } else {
            throw new NotFoundException("Service not found: {$id}");
        }

        if ($this->shared[$id] ?? true) {
            $this->instances[$id] = $obj;
        }
        return $obj;
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id]) || isset($this->factories[$id]) || $this->isAutowireable($id);
    }

    public function tag(string $tag, string $id): void
    {
        $this->tags[$tag][] = $id;
    }

    public function tagged(string $tag): array
    {
        return array_map(fn (string $id): mixed => $this->get($id), $this->tags[$tag] ?? []);
    }

    public function whenFor(string $consumerId, string $dependencyId, callable $factory): void
    {
        $this->contextual[$consumerId][$dependencyId] = $factory;
    }

    private function isAutowireable(string $id): bool
    {
        return class_exists($id) && (new \ReflectionClass($id))->isInstantiable();
    }

    private function autowire(string $class): object
    {
        if (in_array($class, $this->resolving, true)) {
            $chain = implode(' -> ', [...$this->resolving, $class]);
            throw new ContainerException("Circular dependency detected: {$chain}");
        }

        $recipe = $this->recipes[$class] ??= $this->reflectRecipe($class);

        $this->resolving[] = $class;
        try {
            $args = array_map(
                fn (array $spec): mixed => $this->resolveFromRecipe($class, $spec),
                $recipe
            );

            return new $class(...$args);
        } finally {
            array_pop($this->resolving);
        }
    }

    /**
     * The reflection work autowire() needs, done once per class rather than
     * once per instantiation — memoized in $recipes, and skippable
     * altogether when a precompiled recipe map was supplied at construction.
     *
     * @return list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>
     */
    private function reflectRecipe(string $class): array
    {
        $constructor = (new \ReflectionClass($class))->getConstructor();
        if ($constructor === null) {
            return [];
        }

        return array_map(static function (\ReflectionParameter $param): array {
            $type = $param->getType();

            return [
                'name' => $param->getName(),
                'typeName' => ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) ? $type->getName() : null,
                'nullable' => $type !== null && $type->allowsNull(),
                'hasDefault' => $param->isDefaultValueAvailable(),
                'default' => $param->isDefaultValueAvailable() ? $param->getDefaultValue() : null,
            ];
        }, $constructor->getParameters());
    }

    /** @param array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed} $spec */
    private function resolveFromRecipe(string $consumerClass, array $spec): mixed
    {
        $dependencyId = $spec['typeName'];

        if ($dependencyId !== null) {
            if (isset($this->contextual[$consumerClass][$dependencyId])) {
                return ($this->contextual[$consumerClass][$dependencyId])($this);
            }
            if ($this->has($dependencyId)) {
                return $this->get($dependencyId);
            }
        }

        if ($spec['hasDefault']) {
            return $spec['default'];
        }
        if ($spec['nullable']) {
            return null;
        }

        throw new ContainerException(
            "Cannot resolve parameter \${$spec['name']} of {$consumerClass}: " .
            'no type hint, binding, or default value.'
        );
    }

    /**
     * Reflects $seedClasses and everything they transitively autowire (a
     * controller's constructor dependencies, those dependencies' own
     * dependencies, and so on), for a console command to hand to
     * {@see \Spider\Container\AutowiringCache::store()}. A class already
     * bound to an explicit factory via set() is never autowired, so it's
     * skipped here too — reflecting it would compute a recipe nothing uses.
     *
     * @param list<class-string> $seedClasses
     * @return array<class-string, list<array{name: string, typeName: ?class-string, nullable: bool, hasDefault: bool, default: mixed}>>
     */
    public function warmRecipesFor(array $seedClasses): array
    {
        $recipes = [];
        $queue = $seedClasses;

        while ($queue !== []) {
            $class = array_shift($queue);
            if (isset($recipes[$class]) || isset($this->factories[$class]) || !class_exists($class)) {
                continue;
            }

            $recipe = $this->reflectRecipe($class);
            $recipes[$class] = $recipe;

            foreach ($recipe as $spec) {
                if ($spec['typeName'] !== null) {
                    $queue[] = $spec['typeName'];
                }
            }
        }

        return $recipes;
    }
}
