<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;
use Tests\Fixtures\Database\RecordingDatabase;
use Tests\Fixtures\Database\TestDatabase;

/**
 * Identifiers (table and column names) cannot be bound as parameters, so the
 * query builder routes every one through Identifier::quote()'s allow-list
 * and every comparison operator through ComparisonOperator's closed set. A
 * rejected identifier must throw before any statement reaches the database.
 */
final class QueryBuilderIdentifierInjectionTest extends TestCase
{
    private DatabaseInterface $inner;
    private RecordingDatabase $db;

    protected function setUp(): void
    {
        $this->inner = TestDatabase::create();
        $this->inner->query('CREATE TABLE users (id ' . TestDatabase::autoIncrementPrimaryKey($this->inner) . ', name TEXT)');
        $this->inner->query("INSERT INTO users (name) VALUES ('root')");
        $this->db = new RecordingDatabase($this->inner);
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->inner);
    }

    public function test_a_malicious_order_by_column_is_rejected_rather_than_interpolated(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Query($this->db))->table('users')->orderBy('id; DROP TABLE users; --')->get();
    }

    public function test_a_malicious_where_column_never_reaches_sql(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Query($this->db))->table('users')->where('1=1 UNION SELECT sql FROM sqlite_master; --', '=', 1)->get();
    }

    /** @param callable(Query): mixed $attempt */
    #[DataProvider('conditionColumns')]
    public function test_condition_methods_reject_a_column_that_is_not_an_identifier(callable $attempt): void
    {
        try {
            $attempt((new Query($this->db))->table('users'));
            self::fail('The column was not rejected.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('Invalid SQL identifier', $e->getMessage());
        }

        self::assertSame([], $this->db->statements());
        self::assertSame(1, (new Query($this->inner))->table('users')->count());
    }

    /** @return iterable<string, array{0: callable(Query): mixed}> */
    public static function conditionColumns(): iterable
    {
        $column = 'id) OR 1=1; DELETE FROM users; --';

        yield 'orWhere' => [static fn (Query $q) => $q->where('id', 0)->orWhere($column, 1)->delete()];
        yield 'orWhere with an operator' => [static fn (Query $q) => $q->where('id', 0)->orWhere($column, '!=', 0)->delete()];
        yield 'where with null' => [static fn (Query $q) => $q->where($column, null)->delete()];
        yield 'whereNull' => [static fn (Query $q) => $q->whereNull($column)->delete()];
        yield 'whereNotNull' => [static fn (Query $q) => $q->whereNotNull($column)->delete()];
        yield 'whereIn' => [static fn (Query $q) => $q->whereIn($column, [1, 2])->delete()];
        yield 'whereIn with an empty list' => [static fn (Query $q) => $q->whereIn($column, [])->delete()];
        yield 'whereNotIn' => [static fn (Query $q) => $q->whereNotIn($column, [1])->delete()];
        yield 'whereNotIn with an empty list' => [static fn (Query $q) => $q->whereNotIn($column, [])->delete()];
        yield 'inside whereGroup' => [static fn (Query $q) => $q->whereGroup(static fn (Query $g) => $g->whereIn($column, [1]))->delete()];
        yield 'inside orWhereGroup' => [static fn (Query $q) => $q->where('id', 0)->orWhereGroup(static fn (Query $g) => $g->orWhere($column, 1))->delete()];
    }
}
