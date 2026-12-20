<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;
use Tests\Fixtures\Database\TestDatabase;

final class QueryTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
        $this->db->query(
            'CREATE TABLE articles (id ' . TestDatabase::autoIncrementPrimaryKey($this->db) . ', title TEXT, views INTEGER)'
        );
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    private function query(): Query
    {
        return (new Query($this->db))->table('articles');
    }

    public function test_it_inserts_and_reads_a_row(): void
    {
        $id = $this->query()->insert(['title' => 'Hello', 'views' => 3]);

        $row = $this->query()->where('id', '=', (int)$id)->first();

        self::assertNotNull($row);
        self::assertSame('Hello', $row['title']);
        self::assertSame(3, $row['views']);
    }

    public function test_it_filters_with_where_and_orders_results(): void
    {
        $this->query()->insert(['title' => 'B', 'views' => 5]);
        $this->query()->insert(['title' => 'A', 'views' => 5]);
        $this->query()->insert(['title' => 'C', 'views' => 1]);

        $rows = $this->query()->where('views', '=', 5)->orderBy('title', 'ASC')->get();

        self::assertSame(['A', 'B'], array_column($rows, 'title'));
    }

    public function test_where_shorthand_defaults_to_equality(): void
    {
        $this->query()->insert(['title' => 'Only', 'views' => 9]);

        $row = $this->query()->where('views', 9)->first();

        self::assertNotNull($row);
        self::assertSame('Only', $row['title']);
    }

    public function test_it_updates_matching_rows(): void
    {
        $id = $this->query()->insert(['title' => 'Old', 'views' => 0]);

        $affected = $this->query()->where('id', '=', (int)$id)->update(['title' => 'New']);

        self::assertSame(1, $affected);
        self::assertSame('New', $this->query()->where('id', '=', (int)$id)->first()['title']);
    }

    public function test_it_deletes_matching_rows(): void
    {
        $id = $this->query()->insert(['title' => 'Gone', 'views' => 0]);

        $affected = $this->query()->where('id', '=', (int)$id)->delete();

        self::assertSame(1, $affected);
        self::assertNull($this->query()->where('id', '=', (int)$id)->first());
    }

    public function test_first_returns_null_when_nothing_matches(): void
    {
        self::assertNull($this->query()->where('id', '=', 999)->first());
    }

    /** @dataProvider identifierInjectionPoints */
    public function test_it_rejects_an_invalid_identifier_at_every_entry_point(callable $attempt): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $attempt($this->query());
    }

    /** @return iterable<string, array{0: callable(Query): mixed}> */
    public static function identifierInjectionPoints(): iterable
    {
        yield 'table' => [fn (Query $q) => $q->table('users; DROP TABLE users; --')];
        yield 'select column' => [fn (Query $q) => $q->select('id, name); DROP TABLE users; --')];
        yield 'where column' => [fn (Query $q) => $q->where('id = 1); DROP TABLE users; --', '=', 1)];
        yield 'orderBy column' => [fn (Query $q) => $q->orderBy('id; DROP TABLE users; --')];
        yield 'insert key' => [fn (Query $q) => $q->insert(['title; DROP TABLE users; --' => 'x'])];
        yield 'update key' => [fn (Query $q) => $q->update(['title; DROP TABLE users; --' => 'x'])];
    }

    public function test_where_with_an_explicit_operator_and_a_null_value_is_not_confused_with_the_shorthand(): void
    {
        // A row whose title is literally "=" would wrongly match if the null
        // third argument caused the operator string to be reinterpreted as
        // the shorthand's value and bound in its place.
        $this->query()->insert(['title' => '=', 'views' => 1]);

        $rows = $this->query()->where('title', '=', null)->get();

        self::assertSame([], $rows);
    }

    public function test_it_rejects_an_unsupported_where_operator(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->query()->where('id', '1 OR 1=1; --', 'x');
    }

    public function test_it_rejects_an_unsupported_order_direction(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->query()->orderBy('id', 'ASC; DROP TABLE users; --');
    }
}
