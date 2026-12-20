<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Database\DatabaseInterface;
use Spider\Http\Health\HealthController;
use Spider\Http\HttpMethod;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiErrorMiddleware;
use Spider\Http\Middleware\Api\CorsMiddleware;
use Spider\Http\Middleware\Api\JsonBodyMiddleware;
use Spider\Http\Middleware\Api\RateLimitMiddleware;
use Spider\Http\Middleware\MiddlewareQueue;
use Spider\Http\Middleware\RoutingMiddleware;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Http\Middleware\UnreachableRequestHandler;
use Spider\Routing\Dispatcher;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;
use Spider\Routing\Router;
use Spider\Security\Csp\Nonce;
use Tests\Fixtures\Database\FailingDatabase;
use Tests\Fixtures\Database\SqliteDatabase;
use Tests\Fixtures\Http\RateLimit\InMemoryRateLimiter;

/**
 * Requests through the API middleware stack.
 *
 * Covers the same class of ordering bug MiddlewarePipelineTest covers on the
 * web pipeline: SecurityHeadersMiddleware and CorsMiddleware post-process the
 * response after next() returns, so if ApiErrorMiddleware sat above them, an
 * exception caught below would skip their code entirely and an error response
 * would reach the client with neither header set. Also checks that HEAD and
 * plain OPTIONS requests, which monitors and load balancers send, get through
 * the whole stack to routing.
 *
 * The skeleton's real API middleware array is exercised end to end in
 * tests/Functional/ApiPipelineTest.php.
 */
final class ApiMiddlewarePipelineTest extends TestCase
{
    public function test_security_and_cors_headers_apply_to_a_response_produced_by_the_api_error_middleware(): void
    {
        $middlewares = [
            new SecurityHeadersMiddleware(new Nonce(), false),
            new CorsMiddleware(['https://app.example.com']),
            new ApiErrorMiddleware(),
        ];

        $queue = new MiddlewareQueue($middlewares, $this->throwing(new \RuntimeException('boom')));
        $request = (new ServerRequest('GET', new Uri('http://example.com/api/v1/widgets')))
            ->withHeader('Origin', 'https://app.example.com');

        $response = $queue->handle($request);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
        self::assertSame('https://app.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
    }

    public function test_head_on_the_health_route_returns_the_get_status_and_headers_without_a_body(): void
    {
        $get = $this->api(new SqliteDatabase())->handle($this->request('GET', '/api/v1/health'));
        $head = $this->api(new SqliteDatabase())->handle($this->request('HEAD', '/api/v1/health'));

        self::assertSame(200, $get->getStatusCode());
        self::assertSame(200, $head->getStatusCode());
        self::assertSame($get->getHeaders(), $head->getHeaders());
        self::assertStringStartsWith('application/json', $head->getHeaderLine('Content-Type'));
        self::assertSame('', (string)$head->getBody());
    }

    public function test_head_on_the_readiness_route_reports_the_same_status_as_get(): void
    {
        $get = $this->api(new FailingDatabase())->handle($this->request('GET', '/api/v1/ready'));
        $head = $this->api(new FailingDatabase())->handle($this->request('HEAD', '/api/v1/ready'));

        self::assertSame(503, $get->getStatusCode());
        self::assertSame(503, $head->getStatusCode());
        self::assertSame('', (string)$head->getBody());
    }

    public function test_plain_options_is_answered_by_routing_with_the_allowed_methods(): void
    {
        $response = $this->api(new SqliteDatabase())->handle($this->request('OPTIONS', '/api/v1/health'));

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('GET, HEAD, OPTIONS', $response->getHeaderLine('Allow'));
    }

    public function test_a_cors_preflight_is_still_answered_before_routing(): void
    {
        $request = $this->request('OPTIONS', '/api/v1/health')
            ->withHeader('Origin', 'https://app.example.com')
            ->withHeader('Access-Control-Request-Method', 'GET');

        $response = $this->api(new SqliteDatabase())->handle($request);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('https://app.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
        self::assertFalse($response->hasHeader('Allow'));
    }

    public function test_a_method_mismatch_lists_head_and_options_in_the_problem_response(): void
    {
        $response = $this->api(new SqliteDatabase())->handle($this->request('POST', '/api/v1/health'));

        self::assertSame(405, $response->getStatusCode());
        self::assertSame('GET, HEAD, OPTIONS', $response->getHeaderLine('Allow'));
    }

    /** The API pipeline of the application skeleton, minus logging and tracing. */
    private function api(DatabaseInterface $db): MiddlewareQueue
    {
        $routes = new RouteCollection();
        $routes->group('/api/v1', function (RouteCollection $api): void {
            $api->add(Route::controller(HttpMethod::GET, '/health', HealthController::class, 'health'));
            $api->add(Route::controller(HttpMethod::GET, '/ready', HealthController::class, 'ready'));
        });
        $dispatcher = new Dispatcher(sys_get_temp_dir(), static fn (string $class): object => new HealthController($db));

        return new MiddlewareQueue([
            new SecurityHeadersMiddleware(new Nonce(), false),
            new CorsMiddleware(['https://app.example.com']),
            new ApiErrorMiddleware(),
            new JsonBodyMiddleware(),
            new RateLimitMiddleware(new InMemoryRateLimiter(), except: ['/api/v1/health', '/api/v1/ready']),
            new RoutingMiddleware(new Router($routes), $dispatcher),
        ], new UnreachableRequestHandler());
    }

    private function request(string $method, string $path): ServerRequestInterface
    {
        return new ServerRequest($method, new Uri('http://example.com' . $path));
    }

    private function throwing(\Throwable $e): RequestHandlerInterface
    {
        return new class ($e) implements RequestHandlerInterface {
            public function __construct(private readonly \Throwable $e)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                throw $this->e;
            }
        };
    }
}
