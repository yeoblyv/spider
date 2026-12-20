<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Session;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use Spider\Http\Session\NativeSession;
use Spider\Http\Session\RedisSessionHandler;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Redis\InMemoryRedisClient;

/**
 * Native sessions are process-wide state: the save handler, the session id
 * and $_SESSION outlive a test. Each test runs in its own process so the
 * outcome does not depend on which test ran before it.
 */
#[RunTestsInSeparateProcesses]
final class NativeSessionTest extends TestCase
{
    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        session_write_close();
    }

    public function test_set_and_get_round_trip(): void
    {
        $session = new NativeSession();

        $session->set('key', 'value');

        self::assertSame('value', $session->get('key'));
    }

    public function test_get_returns_the_default_for_a_missing_key(): void
    {
        $session = new NativeSession();

        self::assertSame('fallback', $session->get('missing', 'fallback'));
    }

    public function test_has_reflects_presence(): void
    {
        $session = new NativeSession();

        self::assertFalse($session->has('key'));
        $session->set('key', 'value');
        self::assertTrue($session->has('key'));
    }

    public function test_remove_clears_a_key(): void
    {
        $session = new NativeSession();
        $session->set('key', 'value');

        $session->remove('key');

        self::assertFalse($session->has('key'));
    }

    public function test_regenerate_keeps_data_but_changes_the_session_id(): void
    {
        $session = new NativeSession();
        $session->set('key', 'value');
        $before = session_id();

        $session->regenerate();

        self::assertNotSame($before, session_id());
        self::assertSame('value', $session->get('key'));
    }

    public function test_destroy_clears_all_data(): void
    {
        $session = new NativeSession();
        $session->set('key', 'value');

        $session->destroy();

        self::assertFalse($session->has('key'));
    }

    public function test_a_custom_handler_is_registered_and_actually_used(): void
    {
        $redis = new InMemoryRedisClient(new FixedClock());
        $handler = new RedisSessionHandler($redis);
        $session = new NativeSession($handler);

        $session->set('key', 'value');
        $id = session_id();
        self::assertNotFalse($id);

        // PHP only calls the handler's write() when the session closes
        // (script end or an explicit close), not on every $_SESSION mutation.
        session_write_close();

        // Read back directly through the handler, bypassing $_SESSION —
        // proves the data actually landed in Redis, not just PHP's default
        // file store alongside an ignored handler registration.
        self::assertStringContainsString('value', $handler->read($id));
    }

    public function test_the_cookie_policy_is_applied(): void
    {
        (new NativeSession(secure: true, name: 'spider_test'))->start();

        $params = session_get_cookie_params();
        self::assertTrue($params['httponly']);
        self::assertTrue($params['secure']);
        self::assertSame('Lax', $params['samesite']);
        self::assertSame('/', $params['path']);
        self::assertSame('spider_test', session_name());
        self::assertSame('1', ini_get('session.use_strict_mode'));
    }

    public function test_a_session_started_elsewhere_is_refused(): void
    {
        session_start();

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('A PHP session was started outside NativeSession.');
        (new NativeSession())->start();
    }
}
