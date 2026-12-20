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
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Authorization\AuthorizationException;
use Spider\Security\Token\InvalidTokenException;
use Spider\Validation\ValidationException;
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

    /** @return iterable<string, array{\Throwable, int, string}> */
    public static function expectedRejections(): iterable
    {
        yield 'authentication' => [new AuthenticationException('Invalid credentials for bob.'), 401, '401 Unauthorized'];
        yield 'token' => [new InvalidTokenException('Invalid refresh token.'), 401, '401 Unauthorized'];
        yield 'authorization' => [new AuthorizationException('Not authorized to "delete" this resource.'), 403, '403 Forbidden'];
        yield 'validation' => [new ValidationException(['email' => ['The email is invalid.']]), 422, '422 Unprocessable Entity'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('expectedRejections')]
    public function test_security_and_validation_failures_map_to_their_status_without_a_report(\Throwable $exception, int $status, string $body): void
    {
        $reporter = new InMemoryErrorReporter();

        $response = (new ErrorMiddleware(reporter: $reporter))->process($this->request(), $this->throwing($exception));

        self::assertSame($status, $response->getStatusCode());
        self::assertSame($body, (string) $response->getBody());
        self::assertSame([], $reporter->reports());
    }

    public function test_an_error_template_that_throws_leaves_no_buffer_and_no_output(): void
    {
        $middleware = new ErrorMiddleware([500 => dirname(__DIR__, 3) . '/Fixtures/Mvc/throwing_error_template.php']);
        $level = ob_get_level();

        ob_start();
        try {
            $middleware->process($this->request(), $this->throwing(new \LogicException('original')));
            self::fail('The template should have thrown.');
        } catch (\RuntimeException $e) {
            self::assertSame('template boom', $e->getMessage());
        }
        $leaked = (string) ob_get_clean();

        self::assertSame($level, ob_get_level());
        self::assertSame('', $leaked);
    }

    public function test_debug_adds_the_exception_to_the_plain_500_body(): void
    {
        $exception = new \RuntimeException('boom');

        $response = (new ErrorMiddleware(debug: true))->process($this->request(), $this->throwing($exception));

        self::assertSame(500, $response->getStatusCode());
        self::assertStringContainsString('RuntimeException: boom at ' . __FILE__ . ':' . $exception->getLine(), (string) $response->getBody());
    }

    public function test_the_plain_500_body_is_generic_by_default(): void
    {
        $response = (new ErrorMiddleware())->process($this->request(), $this->throwing(new \RuntimeException('boom')));

        self::assertSame('500 Internal Server Error', (string) $response->getBody());
    }
}
