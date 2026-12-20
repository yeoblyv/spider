<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\ClientIp;
use Spider\Http\Factory\ServerRequestFactory;
use Spider\Http\Message\Response;
use Spider\Http\Middleware\CorrelationIdMiddleware;
use Spider\Http\Middleware\TracingMiddleware;
use Spider\Http\TrustedProxies;
use Spider\Observability\Tracing\Tracer;
use Spider\Security\Auth\AuthenticationException;
use Spider\Security\Auth\SessionGuard;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Password\Argon2PasswordHasher;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Http\Session\InMemorySession;
use Tests\Fixtures\Observability\Tracing\InMemorySpanExporter;
use Tests\Fixtures\Security\Auth\InMemoryCredentialStore;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Auth\Throttle\InMemoryThrottleStore;

/**
 * X-Forwarded-For and X-Forwarded-Proto are client-controlled unless a
 * trusted proxy set them. From anyone else they must change neither the
 * request scheme nor the client address that rate limits and login throttles
 * key on; behind a trusted proxy, each client must get its own bucket.
 */
final class ProxyHeaderTrustTest extends TestCase
{
    /** @param array<string, string> $server */
    private static function request(string $trustedProxies, array $server): \Psr\Http\Message\ServerRequestInterface
    {
        return (new ServerRequestFactory(TrustedProxies::fromString($trustedProxies)))
            ->fromArrays($server + ['REQUEST_URI' => '/login', 'HTTP_HOST' => 'example.com']);
    }

    public function test_spoofed_forwarding_headers_from_an_untrusted_peer_change_nothing(): void
    {
        $request = self::request('', ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4']);

        self::assertSame('http', $request->getUri()->getScheme());
        self::assertSame('10.0.0.5', ClientIp::of($request));
    }

    public function test_a_client_cannot_choose_the_request_id_or_join_a_trace(): void
    {
        $headers = [
            'REMOTE_ADDR' => '203.0.113.9',
            'HTTP_X_REQUEST_ID' => 'attacker-chosen',
            'HTTP_TRACEPARENT' => '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01',
        ];
        $pipeline = static fn (ServerRequestInterface $request): ResponseInterface => (new CorrelationIdMiddleware())->process(
            $request,
            new class () implements RequestHandlerInterface {
                public function handle(ServerRequestInterface $request): ResponseInterface
                {
                    $tracer = new Tracer(new FixedClock(), new InMemorySpanExporter());

                    return (new TracingMiddleware($tracer))->process($request, new class () implements RequestHandlerInterface {
                        public function handle(ServerRequestInterface $request): ResponseInterface
                        {
                            return new Response(204);
                        }
                    });
                }
            },
        );

        $direct = $pipeline(self::request('10.0.0.0/8', $headers));
        self::assertNotSame('attacker-chosen', $direct->getHeaderLine('X-Request-Id'));
        self::assertStringNotContainsString('4bf92f3577b34da6a3ce929d0e0e4736', $direct->getHeaderLine('traceparent'));

        $proxied = $pipeline(self::request('10.0.0.0/8', ['REMOTE_ADDR' => '10.0.0.5'] + $headers));
        self::assertSame('attacker-chosen', $proxied->getHeaderLine('X-Request-Id'));
        self::assertStringContainsString('4bf92f3577b34da6a3ce929d0e0e4736', $proxied->getHeaderLine('traceparent'));
    }

    public function test_a_trusted_proxy_cannot_be_used_to_spoof_the_client_from_inside_the_chain(): void
    {
        $request = self::request('10.0.0.0/8', ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 1.2.3.4']);

        self::assertSame('https', $request->getUri()->getScheme());
        self::assertSame('1.2.3.4', ClientIp::of($request));
    }

    public function test_login_throttling_behind_a_trusted_proxy_is_per_client(): void
    {
        $clock = new FixedClock(new \DateTimeImmutable('2026-12-20T10:00:00+00:00'));
        $hasher = new Argon2PasswordHasher('pepper', ['memory_cost' => 1024, 'time_cost' => 1, 'threads' => 1]);
        $credentials = new InMemoryCredentialStore();
        $credentials->register('alice@example.com', new TestIdentity('1'), $hasher->hash('correct-password'));
        $throttles = new InMemoryThrottleStore();
        $guardFor = static function (string $forwardedFor) use ($clock, $hasher, $credentials, $throttles): SessionGuard {
            $request = self::request('10.0.0.0/8', ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_FOR' => $forwardedFor]);

            return new SessionGuard(new InMemorySession(), $credentials, $hasher, new Throttler($throttles, $clock), $clock, ClientIp::of($request));
        };

        for ($i = 0; $i < 4; $i++) {
            try {
                $guardFor('1.2.3.4')->attempt('mallory@example.com', 'guess-' . $i);
            } catch (AuthenticationException) {
            }
        }

        self::assertSame('1', $guardFor('5.6.7.8')->attempt('alice@example.com', 'correct-password')->id());
    }
}
