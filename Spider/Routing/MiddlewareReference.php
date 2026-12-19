<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Resolves route middleware from the application's container when it runs.
 *
 * @since 1.0.0
 */
final class MiddlewareReference implements MiddlewareInterface
{
    /**
     * Refer to a middleware service by its container identifier.
     *
     * @throws \InvalidArgumentException When the identifier is empty.
     */
    public function __construct(
        private readonly ContainerInterface $container,
        private readonly string $serviceId,
    ) {
        if ($serviceId === '') {
            throw new \InvalidArgumentException('A middleware service identifier cannot be empty.');
        }
    }

    /** Return the identifier that can be stored in a route cache. */
    public function getServiceId(): string
    {
        return $this->serviceId;
    }

    /**
     * Invoke the configured service with the current request and handler.
     *
     * @throws ContainerExceptionInterface When the service cannot be resolved.
     * @throws \RuntimeException When the service is not concrete middleware.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $middleware = $this->container->get($this->serviceId);

        if (!$middleware instanceof MiddlewareInterface || $middleware instanceof self) {
            throw new \RuntimeException("Service \"{$this->serviceId}\" must resolve to a middleware implementation.");
        }

        return $middleware->process($request, $handler);
    }
}
