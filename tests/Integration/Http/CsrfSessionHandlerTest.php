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
 * token is the first thing to touch the session, the session must still go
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

        // A form renders the token, then posts it back.
        $token = $tokens->token();
        $response = (new CsrfMiddleware($tokens))->process(
            (new ServerRequest('POST', new Uri('http://example.com/')))->withParsedBody(['_csrf' => $token]),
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
        self::assertSame(204, $response->getStatusCode());
        self::assertContains('read', $handler->calls);
        self::assertContains('write', $handler->calls);
        self::assertSame([], $files);
    }
}
