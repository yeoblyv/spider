<?php

declare(strict_types=1);

namespace Tests\Integration\Routing;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Cache\FileCache;
use Spider\Console\Command\RouteCacheCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Container\Container;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\RoutingMiddleware;
use Spider\Http\Middleware\UnreachableRequestHandler;
use Spider\Routing\Dispatcher;
use Spider\Routing\MiddlewareReference;
use Spider\Routing\Route;
use Spider\Routing\RouteCache;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;
use Tests\Fixtures\Clock\FixedClock;

final class RouteCacheMiddlewareTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/spider-route-cache-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*.cache') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function test_cached_routes_keep_nested_middleware_order_and_policy(): void
    {
        $clock = new FixedClock();
        $writer = new RouteCache(new FileCache($this->directory, $clock));
        $command = new RouteCacheCommand($this->routes(new Container()), $writer);
        $output = new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
        self::assertSame(0, $command->handle(new Input([]), $output));

        $container = new Container();
        $container->set('route.local', fn () => $this->withHeader('local'));
        $container->set('route.inner', fn () => $this->withHeader('inner'));
        $container->set('route.outer', fn () => $this->withHeader('outer'));
        $container->set('route.policy', fn () => new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $request->getAttribute('approved') === true
                    ? $handler->handle($request)
                    : new Response(403);
            }
        });

        $reader = new RouteCache(new FileCache($this->directory, $clock), $container);
        self::assertTrue($reader->has());

        $request = new ServerRequest('GET', new Uri('/outer/inner/start'));
        foreach ([$this->routes($container), $reader->load()] as $routes) {
            $routing = new RoutingMiddleware(new Router($routes), new Dispatcher($this->directory));
            $fallback = new UnreachableRequestHandler();

            $response = $routing->process($request->withAttribute('approved', true), $fallback);
            self::assertSame(307, $response->getStatusCode());
            self::assertSame('/done', $response->getHeaderLine('Location'));
            self::assertSame(['outer', 'inner', 'local', 'local'], $response->getHeader('X-Middleware'));

            $response = $routing->process($request, $fallback);
            self::assertSame(403, $response->getStatusCode());
            self::assertFalse($response->hasHeader('Location'));
        }
    }

    private function routes(ContainerInterface $container): RouteCollection
    {
        $routes = new RouteCollection();
        $routes->group('/outer', function (RouteCollection $outer) use ($container): void {
            $outer->group('/inner', function (RouteCollection $inner) use ($container): void {
                $local = new MiddlewareReference($container, 'route.local');
                $inner->add(Route::redirect('/start', '/done', 307)->withMiddleware($local, $local));
            }, [
                new MiddlewareReference($container, 'route.inner'),
                new MiddlewareReference($container, 'route.policy'),
            ]);
        }, [new MiddlewareReference($container, 'route.outer')]);

        return $routes;
    }

    private function withHeader(string $value): MiddlewareInterface
    {
        return new class ($value) implements MiddlewareInterface {
            public function __construct(private readonly string $value)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request)->withAddedHeader('X-Middleware', $this->value);
            }
        };
    }
}
