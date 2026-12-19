<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Psr\Container\NotFoundExceptionInterface;
use Spider\Container\Container;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\UnreachableRequestHandler;
use Spider\Routing\MiddlewareReference;

final class MiddlewareReferenceTest extends TestCase
{
    public function test_empty_service_id_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MiddlewareReference(new Container(), '');
    }

    public function test_missing_service_fails_instead_of_skipping_middleware(): void
    {
        $reference = new MiddlewareReference(new Container(), 'route.policy');

        $this->expectException(NotFoundExceptionInterface::class);
        $reference->process(new ServerRequest('GET', new Uri('/')), new UnreachableRequestHandler());
    }

    public function test_non_middleware_service_is_rejected(): void
    {
        $container = new Container();
        $container->set('route.policy', fn () => new \stdClass());
        $reference = new MiddlewareReference($container, 'route.policy');

        $this->expectExceptionMessage('Service "route.policy" must resolve to a middleware implementation.');
        $reference->process(new ServerRequest('GET', new Uri('/')), new UnreachableRequestHandler());
    }
}
