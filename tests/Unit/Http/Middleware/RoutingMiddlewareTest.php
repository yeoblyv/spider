<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\MethodNotAllowedHttpException;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Http\HttpMethod;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Stream;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\RoutingMiddleware;
use Spider\Http\Middleware\UnreachableRequestHandler;
use Spider\Routing\Dispatcher;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;

final class RoutingMiddlewareTest extends TestCase
{
    public function test_get_returns_the_route_response_with_its_body(): void
    {
        $response = $this->handle($this->pageRoutes(), 'GET', '/page');

        self::assertSame(201, $response->getStatusCode());
        self::assertSame('page body', (string)$response->getBody());
    }

    public function test_head_returns_the_get_status_and_headers_with_an_empty_body(): void
    {
        $routes = $this->pageRoutes();

        $get = $this->handle($routes, 'GET', '/page');
        $head = $this->handle($routes, 'HEAD', '/page');

        self::assertSame($get->getStatusCode(), $head->getStatusCode());
        self::assertSame($get->getHeaders(), $head->getHeaders());
        self::assertSame('', (string)$head->getBody());
    }

    public function test_head_runs_the_route_middleware(): void
    {
        $routes = new RouteCollection();
        $routes->add(
            Route::callback(HttpMethod::GET, '/page', fn () => new Response(200, Stream::fromString('page body')))
                ->withMiddleware($this->headerAdding('X-Route-Middleware', 'ran'))
        );

        $response = $this->handle($routes, 'HEAD', '/page');

        self::assertSame('ran', $response->getHeaderLine('X-Route-Middleware'));
        self::assertSame('', (string)$response->getBody());
    }

    public function test_head_strips_the_body_of_an_explicit_head_route(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::HEAD, '/page', fn () => (new Response(200, Stream::fromString('unexpected')))->withHeader('X-Handler', 'head')));

        $response = $this->handle($routes, 'HEAD', '/page');

        self::assertSame('head', $response->getHeaderLine('X-Handler'));
        self::assertSame('', (string)$response->getBody());
    }

    public function test_options_on_a_routed_path_answers_204_with_the_allowed_methods(): void
    {
        $response = $this->handle($this->pageRoutes(), 'OPTIONS', '/page');

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('GET, HEAD, OPTIONS', $response->getHeaderLine('Allow'));
        self::assertSame('', (string)$response->getBody());
    }

    public function test_options_lists_the_methods_of_every_route_on_the_path(): void
    {
        $routes = $this->pageRoutes();
        $routes->add(Route::callback([HttpMethod::POST, HttpMethod::DELETE], '/page', fn () => new Response(204)));

        $response = $this->handle($routes, 'OPTIONS', '/page');

        self::assertSame('DELETE, GET, HEAD, OPTIONS, POST', $response->getHeaderLine('Allow'));
    }

    public function test_an_explicit_options_route_handles_options_itself(): void
    {
        $routes = $this->pageRoutes();
        $routes->add(Route::callback(HttpMethod::OPTIONS, '/page', fn () => (new Response(200))->withHeader('X-Handler', 'options')));

        $response = $this->handle($routes, 'OPTIONS', '/page');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('options', $response->getHeaderLine('X-Handler'));
    }

    public function test_options_on_an_unknown_path_is_not_found(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->handle($this->pageRoutes(), 'OPTIONS', '/missing');
    }

    public function test_a_method_mismatch_lists_head_and_options_in_the_allow_header(): void
    {
        try {
            $this->handle($this->pageRoutes(), 'POST', '/page');
            self::fail('A POST to a GET-only path must be rejected.');
        } catch (MethodNotAllowedHttpException $e) {
            self::assertSame(405, $e->getStatusCode());
            self::assertSame(['Allow' => 'GET, HEAD, OPTIONS'], $e->getHeaders());
        }
    }

    public function test_head_on_a_path_without_a_get_route_is_rejected(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::POST, '/submit', fn () => new Response(204)));

        try {
            $this->handle($routes, 'HEAD', '/submit');
            self::fail('HEAD must not reach a POST-only route.');
        } catch (MethodNotAllowedHttpException $e) {
            self::assertSame(['Allow' => 'OPTIONS, POST'], $e->getHeaders());
        }
    }

    private function pageRoutes(): RouteCollection
    {
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::GET, '/page', fn () => (new Response(201, Stream::fromString('page body')))
            ->withHeader('Content-Type', 'text/plain; charset=utf-8')
            ->withHeader('X-Page', 'yes')));

        return $routes;
    }

    private function handle(RouteCollection $routes, string $method, string $path): ResponseInterface
    {
        $middleware = new RoutingMiddleware(new Router($routes), new Dispatcher(sys_get_temp_dir()));

        return $middleware->process(new ServerRequest($method, new Uri('http://example.com' . $path)), new UnreachableRequestHandler());
    }

    private function headerAdding(string $name, string $value): MiddlewareInterface
    {
        return new class ($name, $value) implements MiddlewareInterface {
            public function __construct(private readonly string $name, private readonly string $value)
            {
            }

            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request)->withHeader($this->name, $this->value);
            }
        };
    }
}
