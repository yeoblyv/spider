<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middleware;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\HttpMethod;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Stream;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\FrameMiddleware;
use Spider\Path\PathProvider;

final class FrameMiddlewareTest extends TestCase
{
    private string $public;

    protected function setUp(): void
    {
        $this->public = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-frame-' . bin2hex(random_bytes(6));
        mkdir($this->public);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->public . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->public);
    }

    private function middleware(): FrameMiddleware
    {
        $paths = new PathProvider();
        $paths->setBasePath('public', $this->public);

        return new FrameMiddleware($paths);
    }

    private function html(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return (new Response())
                    ->withHeader('Content-Type', 'text/html; charset=utf-8')
                    ->withBody(Stream::fromString('<main>page</main>'));
            }
        };
    }

    public function test_an_html_page_is_wrapped_in_the_header_and_footer(): void
    {
        file_put_contents($this->public . '/header.php', '<header>');
        file_put_contents($this->public . '/footer.php', '</footer>');

        $response = $this->middleware()->process(new ServerRequest('GET', new Uri('http://example.com/')), $this->html());

        self::assertSame('<header><main>page</main></footer>', (string) $response->getBody());
    }

    public function test_a_head_response_uses_the_same_layout_as_get_before_its_body_is_suppressed(): void
    {
        file_put_contents($this->public . '/header.php', '<header>');
        file_put_contents($this->public . '/footer.php', '</footer>');

        $response = $this->middleware()->process(new ServerRequest('HEAD', new Uri('http://example.com/')), $this->html());

        self::assertSame('<header><main>page</main></footer>', (string) $response->getBody());
    }

    public function test_the_options_list_selects_options_requests_for_wrapping(): void
    {
        file_put_contents($this->public . '/header.php', '<header>');
        $paths = new PathProvider();
        $paths->setBasePath('public', $this->public);
        $middleware = new FrameMiddleware($paths, true, [HttpMethod::OPTIONS]);

        $options = $middleware->process(new ServerRequest('OPTIONS', new Uri('http://example.com/')), $this->html());
        $get = $middleware->process(new ServerRequest('GET', new Uri('http://example.com/')), $this->html());

        self::assertSame('<header><main>page</main>', (string) $options->getBody());
        self::assertSame('<main>page</main>', (string) $get->getBody());
    }

    public function test_a_header_that_throws_leaves_no_buffer_and_no_output(): void
    {
        file_put_contents($this->public . '/header.php', "partial header<?php throw new \\RuntimeException('header boom'); ?>");
        $level = ob_get_level();

        ob_start();
        try {
            $this->middleware()->process(new ServerRequest('GET', new Uri('http://example.com/')), $this->html());
            self::fail('The header should have thrown.');
        } catch (\RuntimeException $e) {
            self::assertSame('header boom', $e->getMessage());
        }
        $leaked = (string) ob_get_clean();

        self::assertSame($level, ob_get_level());
        self::assertSame('', $leaked);
    }
}
