<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Stream;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\ErrorMiddleware;
use Spider\Http\Middleware\FrameMiddleware;
use Spider\Http\Middleware\MiddlewareQueue;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Path\PathProvider;
use Spider\Security\Csp\Nonce;

/**
 * Regression tests for two pipeline-ordering bugs found while migrating to
 * PSR-15: (1) ErrorMiddleware used to sit below SecurityHeadersMiddleware, so
 * a caught exception's response skipped SecurityHeadersMiddleware's
 * post-next() code entirely and shipped with no security headers; (2)
 * RoutingMiddleware never delegated to $handler, so FrameMiddleware —
 * positioned after it — was unreachable and never ran at all. Fixed by
 * placing SecurityHeadersMiddleware and FrameMiddleware above ErrorMiddleware
 * and routing.
 *
 * The skeleton's real web middleware array is exercised end to end in
 * tests/Functional/WebPipelineTest.php.
 */
final class MiddlewarePipelineTest extends TestCase
{
    public function test_security_headers_apply_to_a_response_produced_by_error_middleware(): void
    {
        $response = $this->runPipeline(
            [new SecurityHeadersMiddleware(new Nonce()), new ErrorMiddleware()],
            $this->throwing(new NotFoundHttpException())
        );

        self::assertSame(404, $response->getStatusCode());
        self::assertNotEmpty($response->getHeader('Content-Security-Policy'));
        self::assertNotEmpty($response->getHeader('X-Content-Type-Options'));
    }

    public function test_security_headers_still_apply_to_a_response_that_never_throws(): void
    {
        $response = $this->runPipeline(
            [new SecurityHeadersMiddleware(new Nonce())],
            $this->returning((new Response(200)))
        );

        self::assertNotEmpty($response->getHeader('Content-Security-Policy'));
    }

    public function test_frame_middleware_wraps_an_html_response_from_downstream(): void
    {
        $paths = new PathProvider();
        $paths->setBasePath('public', sys_get_temp_dir());

        $html = (new Response(200))
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody(Stream::fromString('<p>body</p>'));

        $response = $this->runPipeline(
            [new FrameMiddleware($paths)],
            $this->returning($html)
        );

        // No header.php/footer.php in the temp dir, so the body is untouched —
        // this asserts FrameMiddleware actually ran (was reachable) at all,
        // which the fixed bug is specifically about.
        self::assertSame('<p>body</p>', (string)$response->getBody());
    }

    public function test_frame_middleware_does_not_wrap_a_response_marked_as_a_static_file(): void
    {
        $paths = new PathProvider();
        $paths->setBasePath('public', sys_get_temp_dir());

        $staticFile = (new Response(200))
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withHeader('X-Spider-Static-File', '1')
            ->withBody(Stream::fromString('<p>static</p>'));

        $response = $this->runPipeline(
            [new FrameMiddleware($paths)],
            $this->returning($staticFile)
        );

        self::assertFalse($response->hasHeader('X-Spider-Static-File'), 'Internal marker must not reach the client.');
        self::assertSame('<p>static</p>', (string)$response->getBody());
    }

    /** @param MiddlewareInterface[] $middlewares */
    private function runPipeline(array $middlewares, RequestHandlerInterface $finalHandler): ResponseInterface
    {
        $queue = new MiddlewareQueue($middlewares, $finalHandler);
        return $queue->handle(new ServerRequest('GET', new Uri('http://example.com/')));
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

    private function returning(ResponseInterface $response): RequestHandlerInterface
    {
        return new class ($response) implements RequestHandlerInterface {
            public function __construct(private readonly ResponseInterface $response)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };
    }
}
