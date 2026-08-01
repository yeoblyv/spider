<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware\Api;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\BadRequestHttpException;
use Spider\Http\Exception\PayloadTooLargeHttpException;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Stream;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\Api\JsonBodyMiddleware;

final class JsonBodyMiddlewareTest extends TestCase
{
    private function request(string $body, string $contentType = 'application/json'): ServerRequest
    {
        $request = new ServerRequest('POST', new Uri('http://example.com/api/v1/widgets'), Stream::fromString($body));
        return $contentType === '' ? $request : $request->withHeader('Content-Type', $contentType);
    }

    /** @return array{0: RequestHandlerInterface, 1: \Closure(): ?ServerRequestInterface} A handler and a getter for the request it was actually called with. */
    private function capturingHandler(): array
    {
        $captured = null;
        $handler = new class (function (ServerRequestInterface $r) use (&$captured) {
            $captured = $r;
        }) implements RequestHandlerInterface {
            public function __construct(private readonly \Closure $onHandle)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                ($this->onHandle)($request);
                return new Response(200);
            }
        };

        return [$handler, function () use (&$captured) {
            return $captured;
        }];
    }

    public function test_a_valid_json_body_is_parsed_into_the_parsed_body(): void
    {
        [$handler, $captured] = $this->capturingHandler();

        (new JsonBodyMiddleware())->process($this->request('{"name":"Alice"}'), $handler);

        self::assertSame(['name' => 'Alice'], $captured()->getParsedBody());
    }

    public function test_a_non_json_content_type_passes_through_untouched(): void
    {
        [$handler, $captured] = $this->capturingHandler();

        (new JsonBodyMiddleware())->process($this->request('name=Alice', 'application/x-www-form-urlencoded'), $handler);

        self::assertNull($captured()->getParsedBody());
    }

    public function test_an_empty_json_body_parses_to_an_empty_array(): void
    {
        [$handler, $captured] = $this->capturingHandler();

        (new JsonBodyMiddleware())->process($this->request(''), $handler);

        self::assertSame([], $captured()->getParsedBody());
    }

    public function test_malformed_json_throws_a_400(): void
    {
        [$handler] = $this->capturingHandler();

        $this->expectException(BadRequestHttpException::class);
        (new JsonBodyMiddleware())->process($this->request('{"name":'), $handler);
    }

    public function test_a_json_scalar_body_is_rejected(): void
    {
        [$handler] = $this->capturingHandler();

        $this->expectException(BadRequestHttpException::class);
        (new JsonBodyMiddleware())->process($this->request('"just a string"'), $handler);
    }

    public function test_a_body_over_the_byte_limit_throws_413(): void
    {
        [$handler] = $this->capturingHandler();
        $huge = json_encode(['data' => str_repeat('x', 100)]);

        $this->expectException(PayloadTooLargeHttpException::class);
        (new JsonBodyMiddleware(maxBodyBytes: 10))->process($this->request($huge), $handler);
    }

    public function test_a_declared_content_length_over_the_limit_throws_413_before_reading_the_body(): void
    {
        [$handler] = $this->capturingHandler();
        $request = $this->request('{}')->withHeader('Content-Length', '99999999');

        $this->expectException(PayloadTooLargeHttpException::class);
        (new JsonBodyMiddleware(maxBodyBytes: 10))->process($request, $handler);
    }

    public function test_nesting_beyond_the_depth_limit_throws_a_400(): void
    {
        [$handler] = $this->capturingHandler();
        $deep = str_repeat('[', 10) . '1' . str_repeat(']', 10);

        $this->expectException(BadRequestHttpException::class);
        (new JsonBodyMiddleware(maxDepth: 3))->process($this->request($deep), $handler);
    }

    public function test_nesting_within_the_depth_limit_is_accepted(): void
    {
        [$handler, $captured] = $this->capturingHandler();
        $shallow = '{"a":{"b":1}}';

        (new JsonBodyMiddleware(maxDepth: 5))->process($this->request($shallow), $handler);

        self::assertSame(['a' => ['b' => 1]], $captured()->getParsedBody());
    }
}
