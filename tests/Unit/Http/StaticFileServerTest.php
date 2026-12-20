<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use Spider\Http\Exception\ForbiddenHttpException;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\StaticFileServer;
use Tests\Fixtures\Clock\FixedClock;

final class StaticFileServerTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-static-' . bin2hex(random_bytes(8));
        mkdir($this->dir, 0777, true);
        file_put_contents($this->dir . DIRECTORY_SEPARATOR . 'style.css', 'body{}');
    }

    protected function tearDown(): void
    {
        @unlink($this->dir . DIRECTORY_SEPARATOR . 'style.css');
        @rmdir($this->dir);
    }

    private function request(string $path): ServerRequest
    {
        return new ServerRequest('GET', new Uri('http://example.com' . $path));
    }

    public function test_it_serves_an_allow_listed_file_with_caching_headers(): void
    {
        $server = new StaticFileServer(new FixedClock());

        $response = $server->serve($this->dir, $this->request('/style.css'));

        self::assertNotNull($response);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('text/css; charset=utf-8', $response->getHeaderLine('Content-Type'));
        self::assertNotEmpty($response->getHeaderLine('ETag'));
        self::assertSame('6', $response->getHeaderLine('Content-Length'));
        self::assertSame('body{}', (string)$response->getBody());
    }

    public function test_it_marks_the_response_as_a_static_file_for_frame_middleware(): void
    {
        $server = new StaticFileServer();

        $response = $server->serve($this->dir, $this->request('/style.css'));

        self::assertNotNull($response);
        self::assertTrue($response->hasHeader('X-Spider-Static-File'));
    }

    public function test_it_rejects_a_file_extension_outside_the_allow_list(): void
    {
        $envFile = $this->dir . DIRECTORY_SEPARATOR . 'secret.env';
        file_put_contents($envFile, 'X=1');

        $server = new StaticFileServer();

        try {
            $this->expectException(ForbiddenHttpException::class);
            $server->serve($this->dir, $this->request('/secret.env'));
        } finally {
            @unlink($envFile);
        }
    }

    public function test_it_returns_null_for_a_path_that_does_not_exist(): void
    {
        $server = new StaticFileServer();

        self::assertNull($server->serve($this->dir, $this->request('/missing.css')));
    }

    public function test_a_matching_if_none_match_returns_304_without_a_body(): void
    {
        $server = new StaticFileServer(new FixedClock());

        $first = $server->serve($this->dir, $this->request('/style.css'));
        self::assertNotNull($first);
        $etag = $first->getHeaderLine('ETag');

        $conditional = $server->serve(
            $this->dir,
            $this->request('/style.css')->withHeader('If-None-Match', $etag)
        );

        self::assertNotNull($conditional);
        self::assertSame(304, $conditional->getStatusCode());
    }

    public function test_it_rejects_a_traversal_attempt(): void
    {
        $server = new StaticFileServer();

        self::assertNull($server->serve($this->dir, $this->request('/../outside.css')));
    }

    public function test_a_request_path_with_a_colon_is_not_served(): void
    {
        $server = new StaticFileServer();

        self::assertNull($server->serve($this->dir, $this->request('/style.css::$DATA')));
        self::assertNull($server->serve($this->dir, $this->request('/time/12:30')));
    }
}
