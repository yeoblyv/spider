<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Log\LogLevel;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Stream;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\CorrelationIdMiddleware;
use Spider\Http\Middleware\RequestLogMiddleware;
use Tests\Fixtures\Log\InMemoryLogger;

final class RequestLogMiddlewareTest extends TestCase
{
    private function handler(int $status = 200, string $body = ''): RequestHandlerInterface
    {
        return new class ($status, $body) implements RequestHandlerInterface {
            public function __construct(private readonly int $status, private readonly string $body)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new Response($this->status))->withBody(Stream::fromString($this->body));
            }
        };
    }

    public function test_it_logs_the_correlation_id_attached_to_the_request(): void
    {
        $logger = new InMemoryLogger();
        $request = (new ServerRequest('GET', new Uri('http://example.com/widgets')))
            ->withAttribute(CorrelationIdMiddleware::ATTRIBUTE, 'corr-abc-123');

        (new RequestLogMiddleware($logger))->process($request, $this->handler());

        self::assertSame('corr-abc-123', $logger->last()['context']['correlation_id']);
    }

    public function test_a_2xx_response_logs_at_info(): void
    {
        $logger = new InMemoryLogger();
        $request = new ServerRequest('GET', new Uri('http://example.com/widgets'));

        (new RequestLogMiddleware($logger))->process($request, $this->handler(200));

        self::assertSame(LogLevel::INFO, $logger->last()['level']);
    }

    public function test_a_5xx_response_logs_at_error(): void
    {
        $logger = new InMemoryLogger();
        $request = new ServerRequest('GET', new Uri('http://example.com/widgets'));

        (new RequestLogMiddleware($logger))->process($request, $this->handler(500));

        self::assertSame(LogLevel::ERROR, $logger->last()['level']);
    }

    public function test_a_4xx_response_logs_at_warning(): void
    {
        $logger = new InMemoryLogger();
        $request = new ServerRequest('GET', new Uri('http://example.com/widgets'));

        (new RequestLogMiddleware($logger))->process($request, $this->handler(404));

        self::assertSame(LogLevel::WARNING, $logger->last()['level']);
    }
}
