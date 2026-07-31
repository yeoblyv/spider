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

        $reflection = new \ReflectionClass($class);
        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return new $class();
        }

        $this->resolving[] = $class;
        try {
            $args = array_map(
                fn (\ReflectionParameter $param): mixed => $this->resolveParameter($class, $param),
                $constructor->getParameters()
            );
            return $reflection->newInstanceArgs($args);
        } finally {
            array_pop($this->resolving);
        }
    }

    private function resolveParameter(string $consumerClass, \ReflectionParameter $param): mixed
    {
        $type = $param->getType();

        if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
            $dependencyId = $type->getName();

            if (isset($this->contextual[$consumerClass][$dependencyId])) {
                return ($this->contextual[$consumerClass][$dependencyId])($this);
            }
            if ($this->has($dependencyId)) {
                return $this->get($dependencyId);
            }
        }

        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();
        }
        if ($type !== null && $type->allowsNull()) {
            return null;
        }

        throw new ContainerException(
            "Cannot resolve parameter \${$param->getName()} of {$consumerClass}: " .
            'no type hint, binding, or default value.'
        );
    }
}
