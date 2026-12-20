<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\StaticMiddleware;
use Spider\Http\StaticFileServer;
use Spider\Path\PathProvider;
use Tests\Fixtures\Clock\FixedClock;

final class StaticMiddlewareTest extends TestCase
{
    private string $public;

    protected function setUp(): void
    {
        $this->public = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-static-mw-' . bin2hex(random_bytes(6));
        mkdir($this->public);
        file_put_contents($this->public . DIRECTORY_SEPARATOR . 'style.css', 'body{}');
    }

    protected function tearDown(): void
    {
        @unlink($this->public . DIRECTORY_SEPARATOR . 'style.css');
        @rmdir($this->public);
    }

    public function test_get_serves_an_existing_file(): void
    {
        $response = $this->process('GET', '/style.css');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('body{}', (string)$response->getBody());
    }

    public function test_head_serves_an_existing_file_with_the_get_headers_and_an_empty_body(): void
    {
        $get = $this->process('GET', '/style.css');
        $head = $this->process('HEAD', '/style.css');

        self::assertSame(200, $head->getStatusCode());
        self::assertSame($get->getHeaders(), $head->getHeaders());
        self::assertSame('6', $head->getHeaderLine('Content-Length'));
        self::assertSame('', (string)$head->getBody());
    }

    public function test_head_on_a_missing_file_falls_through_to_the_next_handler(): void
    {
        $response = $this->process('HEAD', '/missing.css');

        self::assertSame('next', $response->getHeaderLine('X-Handled-By'));
    }

    public function test_other_methods_are_not_served_from_disk(): void
    {
        $response = $this->process('POST', '/style.css');

        self::assertSame('next', $response->getHeaderLine('X-Handled-By'));
    }

    private function process(string $method, string $path): ResponseInterface
    {
        $paths = new PathProvider();
        $paths->setBasePath('public', $this->public);
        $middleware = new StaticMiddleware(new StaticFileServer(new FixedClock()), $paths);

        return $middleware->process(new ServerRequest($method, new Uri('http://example.com' . $path)), new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new Response(404))->withHeader('X-Handled-By', 'next');
            }
        });
    }
}
