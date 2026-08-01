<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\ErrorMiddleware;
use Tests\Fixtures\Observability\ErrorReporting\InMemoryErrorReporter;

final class ErrorMiddlewareTest extends TestCase
{
    private function request(): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com/widgets'));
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

    public function test_a_response_that_never_throws_passes_through_unchanged(): void
    {
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(200);
            }
        };

        $response = (new ErrorMiddleware())->process($this->request(), $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_an_http_exception_maps_to_its_own_status(): void
    {
        $response = (new ErrorMiddleware())->process($this->request(), $this->throwing(new NotFoundHttpException()));

        self::assertSame(404, $response->getStatusCode());
    }

    public function test_an_unexpected_exception_becomes_a_500(): void
    {
        $response = (new ErrorMiddleware())->process($this->request(), $this->throwing(new \RuntimeException('boom')));

        self::assertSame(500, $response->getStatusCode());
    }

    public function test_an_unexpected_exception_is_forwarded_to_the_error_reporter(): void
    {
        $reporter = new InMemoryErrorReporter();
        $exception = new \RuntimeException('boom');

        (new ErrorMiddleware(reporter: $reporter))->process($this->request(), $this->throwing($exception));

        self::assertCount(1, $reporter->reports());
        self::assertSame($exception, $reporter->reports()[0]['exception']);
    }

    public function test_an_http_exception_is_not_forwarded_to_the_error_reporter(): void
    {
        $reporter = new InMemoryErrorReporter();

        (new ErrorMiddleware(reporter: $reporter))->process($this->request(), $this->throwing(new NotFoundHttpException()));

        self::assertSame([], $reporter->reports());
    }
}
