<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use PHPUnit\Framework\TestCase;
use Spider\Http\Exception\NotFoundHttpException;
use Spider\Http\Middleware\ErrorMiddleware;
use Spider\Http\Middleware\MiddlewareInterface;
use Spider\Http\Middleware\SecurityHeadersMiddleware;
use Spider\Http\RequestInterface;
use Spider\Http\Response;
use Spider\Http\ResponseInterface;
use Spider\Security\Csp\Nonce;
use Tests\Fixtures\Http\FakeRequest;

/**
 * Regression test for a pipeline-ordering bug: when a handler downstream of
 * SecurityHeadersMiddleware throws, ErrorMiddleware previously sat between it
 * and the handler, so the caught exception's response was returned straight
 * from ErrorMiddleware's catch block — it never passed back through
 * SecurityHeadersMiddleware's post-next() code, so error responses shipped
 * with no CSP, X-Content-Type-Options, or other security headers at all.
 * Fixed by placing SecurityHeadersMiddleware above ErrorMiddleware.
 */
final class MiddlewarePipelineTest extends TestCase
{
    public function test_security_headers_apply_to_a_response_produced_by_error_middleware(): void
    {
        $response = $this->runPipeline(
            [new SecurityHeadersMiddleware(new Nonce()), new ErrorMiddleware()],
            fn (): never => throw new NotFoundHttpException()
        );

        self::assertSame('404', $response->getHeader('X-Status-Code'));
        self::assertNotNull($response->getHeader('Content-Security-Policy'));
        self::assertNotNull($response->getHeader('X-Content-Type-Options'));
    }

    public function test_security_headers_still_apply_to_a_response_that_never_throws(): void
    {
        $response = $this->runPipeline(
            [new SecurityHeadersMiddleware(new Nonce()), new ErrorMiddleware()],
            fn (RequestInterface $req, ResponseInterface $res): ResponseInterface => $res->setStatus(200)
        );

        self::assertNotNull($response->getHeader('Content-Security-Policy'));
    }

    /** @param MiddlewareInterface[] $middlewares */
    private function runPipeline(array $middlewares, callable $finalHandler): ResponseInterface
    {
        $runner = array_reduce(
            array_reverse($middlewares),
            fn (callable $next, MiddlewareInterface $mw): callable => fn ($req, $res) => $mw->handle($req, $res, $next),
            $finalHandler
        );

        return $runner(new FakeRequest(), new Response());
    }
}
