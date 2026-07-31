<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\Query;
use Tests\Fixtures\Database\SqliteDatabase;

final class QueryAggregatesTest extends TestCase
{
    private SqliteDatabase $db;

    protected function setUp(): void
    {
        $this->db = new SqliteDatabase();
        $this->db->query('CREATE TABLE sales (id INTEGER PRIMARY KEY AUTOINCREMENT, amount INTEGER)');
        foreach ([10, 20, 30] as $amount) {
            $this->query()->insert(['amount' => $amount]);
        }
    }

    private function query(): Query
    {
        return (new Query($this->db))->table('sales');
    }

    public function test_count_counts_all_rows_by_default(): void
    {
        self::assertSame(3, $this->query()->count());
    }

    public function test_count_respects_where(): void
    {
        self::assertSame(2, $this->query()->where('amount', '>', 10)->count());
    }

    public function test_sum(): void
    {
        self::assertSame(60, $this->query()->sum('amount'));
    }

    public function test_avg(): void
    {
        self::assertSame(20.0, $this->query()->avg('amount'));
    }

    public function test_min_and_max(): void
    {
        self::assertSame(10, $this->query()->min('amount'));
        self::assertSame(30, $this->query()->max('amount'));
    }

    public function test_aggregates_on_an_empty_result_set_are_well_defined(): void
    {
        $empty = $this->query()->where('amount', '>', 1000);

        self::assertSame(0, (clone $empty)->count());
        self::assertSame(0, (clone $empty)->sum('amount'));
        self::assertNull((clone $empty)->avg('amount'));
        self::assertNull((clone $empty)->min('amount'));
    }

    public function test_it_rejects_an_invalid_aggregate_column(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->query()->sum('amount); DROP TABLE sales; --');
    }
}
