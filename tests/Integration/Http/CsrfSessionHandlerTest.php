<?php

declare(strict_types=1);

namespace Tests\Integration\Http;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Http\Middleware\CsrfMiddleware;
use Spider\Http\Session\NativeSession;
use Spider\Security\Csrf\CsrfTokenManager;
use Tests\Fixtures\Http\Session\SpySessionHandler;

/**
 * The CSRF token lives in the session the application configured. When the
 * CSRF middleware is the first thing to touch the session, it must still go
 * through the configured handler, not PHP's default file storage.
 */
final class CsrfSessionHandlerTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_the_configured_handler_stores_the_csrf_token(): void
    {
        $savePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-session-files-' . bin2hex(random_bytes(6));
        mkdir($savePath);
        session_save_path($savePath);
        $handler = new SpySessionHandler();
        $tokens = new CsrfTokenManager(new NativeSession($handler));

        (new CsrfMiddleware($tokens))->process(
            new ServerRequest('GET', new Uri('http://example.com/')),
            new class () implements RequestHandlerInterface {
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    return new Response(204);
                }
            },
        );
        session_write_close();

        $files = glob($savePath . DIRECTORY_SEPARATOR . '*') ?: [];
        @rmdir($savePath);
        self::assertContains('read', $handler->calls);
        self::assertContains('write', $handler->calls);
        self::assertSame([], $files);
    }
}
