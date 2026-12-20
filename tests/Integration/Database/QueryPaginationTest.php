<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;
use Tests\Fixtures\Database\TestDatabase;

final class QueryPaginationTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
        $this->db->query('CREATE TABLE items (id ' . TestDatabase::autoIncrementPrimaryKey($this->db) . ', name TEXT)');
        for ($i = 1; $i <= 25; $i++) {
            $this->query()->insert(['name' => "item-{$i}"]);
        }
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    private function query(): Query
    {
        return (new Query($this->db))->table('items');
    }

    public function test_it_returns_the_requested_page_and_the_total_count(): void
    {
        $page = $this->query()->orderBy('id')->paginate(perPage: 10, page: 2);

        self::assertSame(25, $page->total);
        self::assertSame(10, $page->perPage);
        self::assertSame(2, $page->currentPage);
        self::assertCount(10, $page->items);
        self::assertSame('item-11', $page->items[0]['name']);
        self::assertSame('item-20', $page->items[9]['name']);
    }

    public function test_last_page_is_computed_from_total_and_per_page(): void
    {
        $page = $this->query()->paginate(perPage: 10, page: 1);

        self::assertSame(3, $page->lastPage());
        self::assertTrue($page->hasMorePages());
    }

    public function test_the_final_page_has_no_more_pages(): void
    {
        $page = $this->query()->paginate(perPage: 10, page: 3);

        self::assertCount(5, $page->items);
        self::assertFalse($page->hasMorePages());
    }

    public function test_pagination_respects_where(): void
    {
        $page = $this->query()->where('name', '=', 'item-5')->paginate();

        self::assertSame(1, $page->total);
        self::assertCount(1, $page->items);
    }

    public function test_paginate_does_not_mutate_the_original_query(): void
    {
        $query = $this->query()->orderBy('id');
        $query->paginate(perPage: 5, page: 1);

        // A second call with different arguments must not be affected by the
        // first call's limit/offset leaking back onto the shared instance.
        $again = $query->paginate(perPage: 25, page: 1);

        self::assertCount(25, $again->items);
    }

    public function test_it_rejects_a_per_page_below_one(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->query()->paginate(perPage: 0);
    }

    public function test_it_rejects_a_page_below_one(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->query()->paginate(page: 0);
    }
}
