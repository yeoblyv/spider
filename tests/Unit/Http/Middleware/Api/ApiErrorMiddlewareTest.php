<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware\Api;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\NullLogger;
use Spider\Http\Exception\ForbiddenHttpException;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\ApiErrorMiddleware;
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Authorization\AuthorizationException;
use Spider\Security\Token\ExpiredTokenException;
use Spider\Validation\ValidationException;
use Tests\Fixtures\Observability\ErrorReporting\InMemoryErrorReporter;

final class ApiErrorMiddlewareTest extends TestCase
{
    private function middleware(?InMemoryErrorReporter $reporter = null): ApiErrorMiddleware
    {
        return new ApiErrorMiddleware(new NullLogger(), $reporter ?? new InMemoryErrorReporter());
    }

    private function request(): ServerRequestInterface
    {
        return new ServerRequest('GET', new Uri('http://example.com/api/v1/widgets'));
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
                return new \Spider\Http\Message\Response(200);
            }
        };

        $response = $this->middleware()->process($this->request(), $handler);

        self::assertSame(200, $response->getStatusCode());
    }

    public function test_a_validation_exception_becomes_a_422_problem_with_field_errors(): void
    {
        $response = $this->middleware()->process($this->request(), $this->throwing(
            new ValidationException(['email' => ['The email field is required.']])
        ));

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(['email' => ['The email field is required.']], $body['errors']);
    }

    public function test_an_http_exception_maps_to_its_own_status_and_message(): void
    {
        $response = $this->middleware()->process($this->request(), $this->throwing(
            new NotFoundHttpException('No such widget.')
        ));

        self::assertSame(404, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('Not Found', $body['title']);
        self::assertSame('No such widget.', $body['detail']);
    }

    public function test_an_http_exceptions_headers_are_forwarded(): void
    {
        $response = $this->middleware()->process($this->request(), $this->throwing(
            new ForbiddenHttpException('Nope', ['X-Denied-Reason' => 'policy'])
        ));

        self::assertSame('policy', $response->getHeaderLine('X-Denied-Reason'));
    }

    public function test_an_unexpected_exception_becomes_a_generic_500_that_hides_the_message(): void
    {
        $response = $this->middleware()->process($this->request(), $this->throwing(
            new \RuntimeException('SELECT * FROM users WHERE password = \'leaked\'')
        ));

        self::assertSame(500, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('Internal Server Error', $body['title']);
        self::assertStringNotContainsString('SELECT', (string)$response->getBody());
        self::assertArrayNotHasKey('detail', $body);
    }

    public function test_an_unexpected_exception_is_forwarded_to_the_error_reporter(): void
    {
        $reporter = new InMemoryErrorReporter();
        $exception = new \RuntimeException('boom');

        $this->middleware($reporter)->process($this->request(), $this->throwing($exception));

        self::assertCount(1, $reporter->reports());
        self::assertSame($exception, $reporter->reports()[0]['exception']);
    }

    public function test_a_validation_exception_is_not_forwarded_to_the_error_reporter(): void
    {
        $reporter = new InMemoryErrorReporter();

        $this->middleware($reporter)->process($this->request(), $this->throwing(
            new ValidationException(['email' => ['required']])
        ));

        self::assertSame([], $reporter->reports());
    }

    public function test_an_http_exception_is_not_forwarded_to_the_error_reporter(): void
    {
        $reporter = new InMemoryErrorReporter();

        $this->middleware($reporter)->process($this->request(), $this->throwing(
            new NotFoundHttpException()
        ));

        self::assertSame([], $reporter->reports());
    }

    public function test_an_authentication_failure_becomes_a_401_problem(): void
    {
        $reporter = new InMemoryErrorReporter();

        $response = $this->middleware($reporter)->process($this->request(), $this->throwing(new AuthenticationException('Invalid credentials for bob.')));

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('Bearer', $response->getHeaderLine('WWW-Authenticate'));
        self::assertStringContainsString('Authentication required.', (string) $response->getBody());
        self::assertStringNotContainsString('bob', (string) $response->getBody());
        self::assertSame([], $reporter->reports());
    }

    public function test_a_token_failure_becomes_a_401_problem(): void
    {
        $response = $this->middleware()->process($this->request(), $this->throwing(new ExpiredTokenException('Refresh token has expired.')));

        self::assertSame(401, $response->getStatusCode());
        self::assertStringNotContainsString('expired', (string) $response->getBody());
    }

    public function test_an_authorization_failure_becomes_a_403_problem(): void
    {
        $reporter = new InMemoryErrorReporter();

        $response = $this->middleware($reporter)->process($this->request(), $this->throwing(new AuthorizationException('Not authorized to "delete" this resource.')));

        self::assertSame(403, $response->getStatusCode());
        self::assertStringStartsWith('application/problem+json', $response->getHeaderLine('Content-Type'));
        self::assertStringNotContainsString('delete', (string) $response->getBody());
        self::assertSame([], $reporter->reports());
    }
}
