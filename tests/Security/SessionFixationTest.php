<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Spider\Http\Session\NativeSession;
use Spider\Http\Session\RedisSessionHandler;
use Tests\Fixtures\Clock\MutableClock;
use Tests\Fixtures\Redis\InMemoryRedisClient;

/**
 * Session fixation: an attacker plants a session id of their choosing (a
 * crafted link, a cookie set on a sibling domain) and waits for the victim
 * to log in under it. The server must replace any id it never issued.
 */
final class SessionFixationTest extends TestCase
{
    private const PLANTED = 'attackerchosensessionid0123456789abcdef';

    #[RunInSeparateProcess]
    public function test_a_planted_id_is_not_adopted_with_file_storage(): void
    {
        $savePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-fixation-' . bin2hex(random_bytes(6));
        mkdir($savePath);
        session_save_path($savePath);
        $_COOKIE[session_name()] = self::PLANTED;

        (new NativeSession())->start();
        $id = session_id();
        session_destroy();
        array_map('unlink', glob($savePath . DIRECTORY_SEPARATOR . '*') ?: []);
        rmdir($savePath);

        self::assertNotSame(self::PLANTED, $id);
        self::assertNotSame('', $id);
    }

    #[RunInSeparateProcess]
    public function test_a_planted_id_is_not_adopted_with_redis_storage(): void
    {
        $_COOKIE[session_name()] = self::PLANTED;
        $handler = new RedisSessionHandler(new InMemoryRedisClient(new MutableClock(new \DateTimeImmutable('2026-12-20T10:00:00+00:00'))));

        (new NativeSession($handler))->start();

        self::assertNotSame(self::PLANTED, session_id());
        self::assertNotSame('', session_id());
    }
}
