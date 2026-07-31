<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\ConnectionManager;
use Tests\Fixtures\Database\SqliteDatabase;

final class ConnectionManagerTest extends TestCase
{
    public function test_it_resolves_the_default_connection_when_no_name_is_given(): void
    {
        $manager = new ConnectionManager();
        $db = new SqliteDatabase();
        $manager->register('default', fn () => $db);

        self::assertSame($db, $manager->connection());
    }

    public function test_it_resolves_a_named_connection(): void
    {
        $manager = new ConnectionManager();
        $default = new SqliteDatabase();
        $reporting = new SqliteDatabase();
        $manager->register('default', fn () => $default);
        $manager->register('reporting', fn () => $reporting);

        self::assertSame($reporting, $manager->connection('reporting'));
        self::assertSame($default, $manager->connection());
    }

    public function test_it_builds_a_connection_lazily_and_only_once(): void
    {
        $manager = new ConnectionManager();
        $calls = 0;
        $manager->register('default', function () use (&$calls) {
            $calls++;
            return new SqliteDatabase();
        });

        self::assertSame(0, $calls);
        $manager->connection();
        $manager->connection();
        self::assertSame(1, $calls);
    }

    public function test_it_throws_for_an_unregistered_connection_name(): void
    {
        $manager = new ConnectionManager();

        $this->expectException(\RuntimeException::class);

        $manager->connection('missing');
    }

    public function test_has_reports_whether_a_name_is_registered(): void
    {
        $manager = new ConnectionManager();

        self::assertFalse($manager->has('default'));
        $manager->register('default', fn () => new SqliteDatabase());
        self::assertTrue($manager->has('default'));
    }

    public function test_a_custom_default_name_is_honored(): void
    {
        $manager = new ConnectionManager('primary');
        $db = new SqliteDatabase();
        $manager->register('primary', fn () => $db);

        self::assertSame($db, $manager->connection());
    }
}
