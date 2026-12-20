<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;
use Tests\Fixtures\Database\TestDatabase;

final class QueryJoinsTest extends TestCase
{
    private DatabaseInterface $db;

    protected function setUp(): void
    {
        $this->db = TestDatabase::create();
        $this->db->query('CREATE TABLE authors (id ' . TestDatabase::autoIncrementPrimaryKey($this->db) . ', name TEXT)');
        $this->db->query('CREATE TABLE posts (id ' . TestDatabase::autoIncrementPrimaryKey($this->db) . ', author_id INTEGER, title TEXT)');

        $alice = (new Query($this->db))->table('authors')->insert(['name' => 'Alice']);
        (new Query($this->db))->table('authors')->insert(['name' => 'Bob']); // no posts
        (new Query($this->db))->table('posts')->insert(['author_id' => (int)$alice, 'title' => 'First post']);
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->db);
    }

    public function test_inner_join_returns_only_matching_rows(): void
    {
        $rows = (new Query($this->db))
            ->table('authors')
            ->select('authors.name, posts.title')
            ->join('posts', 'authors.id', '=', 'posts.author_id')
            ->get();

        self::assertCount(1, $rows);
        self::assertSame('Alice', $rows[0]['name']);
        self::assertSame('First post', $rows[0]['title']);
    }

    public function test_left_join_includes_rows_with_no_match(): void
    {
        $rows = (new Query($this->db))
            ->table('authors')
            ->select('authors.name, posts.title')
            ->leftJoin('posts', 'authors.id', '=', 'posts.author_id')
            ->orderBy('authors.name')
            ->get();

        self::assertCount(2, $rows);
        self::assertSame('Alice', $rows[0]['name']);
        self::assertSame('First post', $rows[0]['title']);
        self::assertSame('Bob', $rows[1]['name']);
        self::assertNull($rows[1]['title']);
    }

    public function test_a_left_join_with_where_null_finds_rows_without_a_match(): void
    {
        $rows = (new Query($this->db))
            ->table('authors')
            ->select('authors.name')
            ->leftJoin('posts', 'authors.id', '=', 'posts.author_id')
            ->whereNull('posts.id')
            ->get();

        self::assertSame([['name' => 'Bob']], $rows);
    }

    public function test_it_rejects_an_invalid_join_table(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Query($this->db))->table('authors')->join('posts; DROP TABLE posts; --', 'authors.id', '=', 'posts.author_id');
    }

    public function test_it_rejects_an_unsupported_join_operator(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Query($this->db))->table('authors')->join('posts', 'authors.id', '1=1; --', 'posts.author_id');
    }
}
