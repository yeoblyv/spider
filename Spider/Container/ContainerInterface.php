<?php

declare(strict_types=1);

namespace Spider\Container;

/**
 * Spider's own container contract: PSR-11 plus the extensions the framework
 * and its plugins need — tagged services and contextual bindings.
 */
interface ContainerInterface extends \Psr\Container\ContainerInterface
{
    /**
     * Register a service factory. When $shared is true the instance is a
     * singleton, built once on first access and reused after.
     *
     * @param callable(Container): mixed $factory
     */
    public function set(string $id, callable $factory, bool $shared = true): void;

    /**
     * Resolve a service, constructing it lazily on first access.
     *
     * A service without a registered factory is autowired when $id names an
     * instantiable class: constructor parameters are resolved recursively by
     * type, falling back to a parameter's default value or null when its
     * type is nullable.
     *
     * @throws \Psr\Container\NotFoundExceptionInterface   When $id is not registered and cannot be autowired.
     * @throws \Psr\Container\ContainerExceptionInterface  On any other resolution failure.
     */
    public function get(string $id): mixed;

    /** Whether $id is registered, or can be resolved by autowiring. */
    public function has(string $id): bool;

    /**
     * Register $id under $tag, so it can be resolved as part of a group
     * (event listeners, middleware, CLI commands, ...) via {@see tagged()}.
     */
    public function tag(string $tag, string $id): void;

    /**
     * Resolve every service registered under $tag, in registration order.
     *
     * @return mixed[]
     */
    public function tagged(string $tag): array;

    /**
     * Bind $dependencyId to $factory only when it is resolved as a
     * constructor dependency of $consumerId during autowiring. Falls back to
     * the global binding (or further autowiring) for every other consumer.
     *
     * @param callable(Container): mixed $factory
     */
    public function whenFor(string $consumerId, string $dependencyId, callable $factory): void;
}
