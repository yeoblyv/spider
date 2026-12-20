<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Container\Container;
use Spider\Database\DatabaseInterface;
use Spider\Database\Query;
use Tests\Fixtures\Database\RecordingDatabase;
use Tests\Fixtures\Database\TestDatabase;

final class QueryConditionsTest extends TestCase
{
    private DatabaseInterface $inner;
    private RecordingDatabase $db;
    /** @var array<string, int> */
    private array $ids = [];

    protected function setUp(): void
    {
        $this->inner = TestDatabase::create();
        $this->db = new RecordingDatabase($this->inner);
        $this->db->query(
            'CREATE TABLE items (id ' . TestDatabase::autoIncrementPrimaryKey($this->inner) . ','
            . ' name VARCHAR(50) NOT NULL, category VARCHAR(20) NULL, score INTEGER NOT NULL, deleted_at VARCHAR(32) NULL)'
        );

        $rows = [
            ['name' => 'alpha', 'category' => 'a', 'score' => 9, 'deleted_at' => null],
            ['name' => 'bravo', 'category' => 'a', 'score' => 2, 'deleted_at' => '2026-01-01 00:00:00'],
            ['name' => 'charlie', 'category' => 'b', 'score' => 7, 'deleted_at' => null],
            ['name' => 'delta', 'category' => 'b', 'score' => 1, 'deleted_at' => '2026-02-01 00:00:00'],
            ['name' => 'echo', 'category' => null, 'score' => 5, 'deleted_at' => '2026-03-01 00:00:00'],
        ];
        foreach ($rows as $row) {
            $this->ids[$row['name']] = (int) $this->items()->insert($row);
        }
    }

    protected function tearDown(): void
    {
        TestDatabase::release($this->inner);
    }

    public function test_table_returns_a_new_statement_and_leaves_the_original_unchanged(): void
    {
        $entry = new Query($this->db);
        $base = $entry->table('items')->where('name', 'alpha')->orderBy('name')->limit(1);

        $fresh = $base->table('items');

        self::assertNotSame($base, $fresh);
        self::assertSame(5, $fresh->count());
        self::assertSame('SELECT COUNT(*) AS aggregate FROM `items`', $this->db->last()['sql']);
        self::assertSame(['alpha'], self::names($base->get()));
        self::assertSame(5, $entry->table('items')->count());
    }

    public function test_a_query_shared_by_the_container_serves_independent_statements(): void
    {
        $container = new Container();
        $container->set(DatabaseInterface::class, fn (): DatabaseInterface => $this->db);

        $first = $container->get(Query::class);
        $second = $container->get(Query::class);
        self::assertInstanceOf(Query::class, $first);
        self::assertInstanceOf(Query::class, $second);
        self::assertSame($first, $second);

        $alpha = $first->table('items')->where('id', $this->ids['alpha'])->first();
        $bravo = $second->table('items')->where('id', $this->ids['bravo'])->first();

        self::assertSame('alpha', $alpha['name'] ?? null);
        self::assertSame('bravo', $bravo['name'] ?? null);
    }

    /** @param callable(Query): mixed $call */
    #[DataProvider('methodsThatNeedATable')]
    public function test_a_query_without_a_table_refuses_clause_and_terminal_methods(callable $call): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('call table() first');

        $call(new Query($this->db));
    }

    /** @return iterable<string, array{0: callable(Query): mixed}> */
    public static function methodsThatNeedATable(): iterable
    {
        yield 'select' => [static fn (Query $q) => $q->select('id')];
        yield 'where' => [static fn (Query $q) => $q->where('id', 1)];
        yield 'orWhere' => [static fn (Query $q) => $q->orWhere('id', 1)];
        yield 'whereNull' => [static fn (Query $q) => $q->whereNull('deleted_at')];
        yield 'whereNotNull' => [static fn (Query $q) => $q->whereNotNull('deleted_at')];
        yield 'whereIn' => [static fn (Query $q) => $q->whereIn('id', [1])];
        yield 'whereNotIn' => [static fn (Query $q) => $q->whereNotIn('id', [1])];
        yield 'whereGroup' => [static fn (Query $q) => $q->whereGroup(static fn (Query $g) => $g->where('id', 1))];
        yield 'orWhereGroup' => [static fn (Query $q) => $q->orWhereGroup(static fn (Query $g) => $g->where('id', 1))];
        yield 'join' => [static fn (Query $q) => $q->join('other', 'items.id', '=', 'other.item_id')];
        yield 'leftJoin' => [static fn (Query $q) => $q->leftJoin('other', 'items.id', '=', 'other.item_id')];
        yield 'rightJoin' => [static fn (Query $q) => $q->rightJoin('other', 'items.id', '=', 'other.item_id')];
        yield 'orderBy' => [static fn (Query $q) => $q->orderBy('id')];
        yield 'limit' => [static fn (Query $q) => $q->limit(1)];
        yield 'offset' => [static fn (Query $q) => $q->offset(1)];
        yield 'get' => [static fn (Query $q) => $q->get()];
        yield 'first' => [static fn (Query $q) => $q->first()];
        yield 'paginate' => [static fn (Query $q) => $q->paginate()];
        yield 'count' => [static fn (Query $q) => $q->count()];
        yield 'sum' => [static fn (Query $q) => $q->sum('score')];
        yield 'avg' => [static fn (Query $q) => $q->avg('score')];
        yield 'min' => [static fn (Query $q) => $q->min('score')];
        yield 'max' => [static fn (Query $q) => $q->max('score')];
        yield 'insert' => [static fn (Query $q) => $q->insert(['name' => 'x', 'score' => 0])];
        yield 'update' => [static fn (Query $q) => $q->update(['score' => 0])];
        yield 'delete' => [static fn (Query $q) => $q->delete()];
    }

    public function test_conditions_on_the_instance_table_was_called_on_are_refused(): void
    {
        $query = new Query($this->db);
        $query->table('items');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('use the query it returns');

        $query->where('name', 'alpha')->delete();
    }

    /**
     * @param callable(Query): Query $conditions
     * @param list<string> $expected
     * @param list<mixed> $params
     */
    #[DataProvider('nullComparisons')]
    public function test_null_comparisons_compile_to_is_null_checks(callable $conditions, array $expected, string $where, array $params): void
    {
        $rows = $conditions($this->items())->get();

        self::assertSame($expected, self::names($rows));
        self::assertSame(['sql' => 'SELECT * FROM `items` WHERE ' . $where, 'params' => $params], $this->db->last());
    }

    /** @return iterable<string, array{0: callable(Query): Query, 1: list<string>, 2: string, 3: list<mixed>}> */
    public static function nullComparisons(): iterable
    {
        $null = ['alpha', 'charlie'];
        $notNull = ['bravo', 'delta', 'echo'];

        yield 'two-argument form' => [static fn (Query $q) => $q->where('deleted_at', null), $null, '`deleted_at` IS NULL', []];
        yield 'equals' => [static fn (Query $q) => $q->where('deleted_at', '=', null), $null, '`deleted_at` IS NULL', []];
        yield 'not equals' => [static fn (Query $q) => $q->where('deleted_at', '!=', null), $notNull, '`deleted_at` IS NOT NULL', []];
        yield 'whereNull' => [static fn (Query $q) => $q->whereNull('deleted_at'), $null, '`deleted_at` IS NULL', []];
        yield 'whereNotNull' => [static fn (Query $q) => $q->whereNotNull('deleted_at'), $notNull, '`deleted_at` IS NOT NULL', []];
        yield 'orWhere two-argument form' => [
            static fn (Query $q) => $q->where('name', 'delta')->orWhere('deleted_at', null),
            ['alpha', 'charlie', 'delta'],
            '`name` = ? OR `deleted_at` IS NULL',
            ['delta'],
        ];
        yield 'orWhere not equals' => [
            static fn (Query $q) => $q->where('name', 'alpha')->orWhere('deleted_at', '!=', null),
            ['alpha', 'bravo', 'delta', 'echo'],
            '`name` = ? OR `deleted_at` IS NOT NULL',
            ['alpha'],
        ];
    }

    public function test_counting_with_null_comparisons(): void
    {
        self::assertSame(2, $this->items()->where('deleted_at', null)->count());
        self::assertSame(3, $this->items()->where('deleted_at', '!=', null)->count());
    }

    #[DataProvider('operatorsThatCannotCompareWithNull')]
    public function test_where_rejects_null_with_an_ordering_or_pattern_operator(string $operator): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot compare with null');

        $this->items()->where('deleted_at', $operator, null);
    }

    #[DataProvider('operatorsThatCannotCompareWithNull')]
    public function test_or_where_rejects_null_with_an_ordering_or_pattern_operator(string $operator): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot compare with null');

        $this->items()->where('name', 'alpha')->orWhere('deleted_at', $operator, null);
    }

    /** @return iterable<string, array{0: string}> */
    public static function operatorsThatCannotCompareWithNull(): iterable
    {
        foreach (['<', '<=', '>', '>=', 'LIKE', 'not like'] as $operator) {
            yield $operator => [$operator];
        }
    }

    public function test_where_in_matches_any_listed_value(): void
    {
        $rows = $this->items()->whereIn('name', ['x' => 'delta', 'y' => 'alpha', 'z' => 'nobody'])->get();

        self::assertSame(['alpha', 'delta'], self::names($rows));
        self::assertSame(
            ['sql' => 'SELECT * FROM `items` WHERE `name` IN (?, ?, ?)', 'params' => ['delta', 'alpha', 'nobody']],
            $this->db->last()
        );
    }

    public function test_where_in_with_an_empty_list_matches_no_row(): void
    {
        self::assertSame([], $this->items()->whereIn('id', [])->get());
        self::assertSame(['sql' => 'SELECT * FROM `items` WHERE 1 = 0', 'params' => []], $this->db->last());
        self::assertSame(0, $this->items()->whereIn('id', [])->count());
    }

    public function test_where_not_in_excludes_listed_values(): void
    {
        $rows = $this->items()->whereNotIn('id', [$this->ids['alpha'], $this->ids['delta']])->get();

        self::assertSame(['bravo', 'charlie', 'echo'], self::names($rows));
        self::assertSame('SELECT * FROM `items` WHERE `id` NOT IN (?, ?)', $this->db->last()['sql']);
    }

    public function test_where_not_in_with_an_empty_list_excludes_nothing(): void
    {
        $rows = $this->items()->whereNotIn('id', [])->get();

        self::assertSame(['alpha', 'bravo', 'charlie', 'delta', 'echo'], self::names($rows));
        self::assertSame(['sql' => 'SELECT * FROM `items` WHERE 1 = 1', 'params' => []], $this->db->last());
    }

    public function test_an_empty_where_not_in_inside_an_or_group_still_matches_every_row(): void
    {
        $rows = $this->items()
            ->where('name', 'alpha')
            ->orWhereGroup(static fn (Query $g) => $g->whereNotIn('id', []))
            ->get();

        self::assertCount(5, $rows);
    }

    public function test_where_not_in_does_not_match_null_columns(): void
    {
        $rows = $this->items()->whereNotIn('category', ['a'])->get();

        self::assertSame(['charlie', 'delta'], self::names($rows));
    }

    /** @param callable(Query): mixed $call */
    #[DataProvider('inListsWithNull')]
    public function test_in_lists_reject_null(callable $call): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot contain null');

        $call($this->items());
    }

    /** @return iterable<string, array{0: callable(Query): mixed}> */
    public static function inListsWithNull(): iterable
    {
        yield 'whereIn' => [static fn (Query $q) => $q->whereIn('category', ['a', null])];
        yield 'whereNotIn' => [static fn (Query $q) => $q->whereNotIn('category', [null])];
    }

    public function test_and_binds_tighter_than_or(): void
    {
        $rows = $this->items()
            ->where('category', 'a')
            ->where('score', '>', 5)
            ->orWhere('name', 'delta')
            ->get();

        self::assertSame(['alpha', 'delta'], self::names($rows));
        self::assertSame(
            ['sql' => 'SELECT * FROM `items` WHERE `category` = ? AND `score` > ? OR `name` = ?', 'params' => ['a', 5, 'delta']],
            $this->db->last()
        );
    }

    public function test_a_group_overrides_the_default_precedence(): void
    {
        $rows = $this->items()
            ->where('category', 'a')
            ->whereGroup(static fn (Query $g) => $g->where('score', '>', 5)->orWhere('name', 'delta'))
            ->get();

        self::assertSame(['alpha'], self::names($rows));
        self::assertSame(
            ['sql' => 'SELECT * FROM `items` WHERE `category` = ? AND (`score` > ? OR `name` = ?)', 'params' => ['a', 5, 'delta']],
            $this->db->last()
        );
    }

    public function test_or_where_group_combines_a_group_with_or(): void
    {
        $rows = $this->items()
            ->where('category', 'a')
            ->orWhereGroup(static fn (Query $g) => $g->where('category', 'b')->where('score', '>', 5))
            ->get();

        self::assertSame(['alpha', 'bravo', 'charlie'], self::names($rows));
        self::assertSame(
            ['sql' => 'SELECT * FROM `items` WHERE `category` = ? OR (`category` = ? AND `score` > ?)', 'params' => ['a', 'b', 5]],
            $this->db->last()
        );
    }

    public function test_groups_nest_and_keep_bindings_in_clause_order(): void
    {
        $rows = $this->items()
            ->whereGroup(static fn (Query $g) => $g
                ->where('category', 'a')
                ->orWhereGroup(static fn (Query $inner) => $inner->where('category', 'b')->whereNull('deleted_at')))
            ->where('score', '>', 2)
            ->get();

        self::assertSame(['alpha', 'charlie'], self::names($rows));
        self::assertSame(
            [
                'sql' => 'SELECT * FROM `items` WHERE (`category` = ? OR (`category` = ? AND `deleted_at` IS NULL)) AND `score` > ?',
                'params' => ['a', 'b', 2],
            ],
            $this->db->last()
        );
    }

    public function test_a_group_callback_gets_a_fresh_query_on_the_same_table(): void
    {
        $outer = $this->items()->where('name', 'alpha');
        $seen = null;

        $outer->whereGroup(static function (Query $g) use ($outer, &$seen): void {
            self::assertNotSame($outer, $g);
            $seen = $g->count();
            $g->where('score', '>', 0);
        });

        self::assertSame(5, $seen);
        self::assertSame(['alpha'], self::names($outer->get()));
    }

    public function test_a_group_without_conditions_adds_nothing(): void
    {
        $rows = $this->items()->where('name', 'alpha')->orWhereGroup(static fn (Query $g) => null)->get();

        self::assertSame(['alpha'], self::names($rows));
        self::assertSame('SELECT * FROM `items` WHERE `name` = ?', $this->db->last()['sql']);
    }

    public function test_a_group_refuses_anything_but_conditions(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('only conditions');

        $this->items()->whereGroup(static fn (Query $g) => $g->where('score', '>', 1)->orderBy('name'));
    }

    public function test_update_binds_set_values_before_grouped_conditions(): void
    {
        $affected = $this->items()
            ->whereGroup(static fn (Query $g) => $g->where('category', 'b')->orWhere('name', 'bravo'))
            ->where('score', '<', 7)
            ->update(['category' => 'z', 'score' => 0]);

        self::assertSame(2, $affected);
        self::assertSame(
            [
                'sql' => 'UPDATE `items` SET `category` = ?, `score` = ? WHERE (`category` = ? OR `name` = ?) AND `score` < ?',
                'params' => ['z', 0, 'b', 'bravo', 7],
            ],
            $this->db->last()
        );
        self::assertSame(['bravo', 'delta'], self::names($this->items()->where('category', 'z')->where('score', 0)->get()));
        self::assertSame(7, (int) $this->items()->where('name', 'charlie')->max('score'));
    }

    public function test_delete_uses_in_and_or_conditions(): void
    {
        $deleted = $this->items()->whereIn('name', ['alpha', 'echo'])->orWhere('deleted_at', null)->delete();

        self::assertSame(3, $deleted);
        self::assertSame(
            ['sql' => 'DELETE FROM `items` WHERE `name` IN (?, ?) OR `deleted_at` IS NULL', 'params' => ['alpha', 'echo']],
            $this->db->last()
        );
        self::assertSame(['bravo', 'delta'], self::names($this->items()->get()));
    }

    private function items(): Query
    {
        return (new Query($this->db))->table('items');
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return list<string>
     */
    private static function names(array $rows): array
    {
        $names = array_map(static fn (array $row): string => (string) $row['name'], $rows);
        sort($names);

        return $names;
    }
}
