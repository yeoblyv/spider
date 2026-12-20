<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Fluent query builder.
 *
 * A Query without a table is an entry point: it holds only the connection,
 * and every clause and terminal method refuses to run on it. table() returns
 * a new Query for one statement and leaves the entry point unchanged, so
 * conditions, joins and limits never carry over from one statement to the
 * next and an entry point is safe to share, for example as a container
 * service. Clause methods modify and return the query they are called on;
 * clone it to build two statements from a common start.
 *
 * Values are always bound as parameters. Identifiers (table, column) are
 * validated against an allow-list and quoted via {@see Identifier::quote()};
 * comparison operators and join types are validated against
 * {@see ComparisonOperator} / {@see JoinType}. No caller-supplied string
 * reaches SQL without validation.
 */
class Query
{
    private ?string $table = null;
    /** @var list<array{boolean: 'AND'|'OR', sql: string, bindings: list<mixed>}> */
    private array $clauses = [];
    private string $select = '*';
    /** @var list<string> */
    private array $joins = [];
    private ?int $limit = null;
    private ?int $offset = null;
    /** @var list<string> */
    private array $orderBy = [];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Start a new statement on $table.
     *
     * Returns a new Query on the same connection with only the table set.
     * This instance is left unchanged, and nothing set on it carries over.
     *
     * @throws \InvalidArgumentException When $table is not a valid identifier.
     */
    public function table(string $table): self
    {
        $query = new self($this->db);
        $query->table = Identifier::quote($table);
        return $query;
    }

    /**
     * Column list to select. Accepts "*" or a comma-separated list of
     * identifiers; expressions (aliases, aggregates) are not supported yet.
     *
     * @throws \InvalidArgumentException When a column is not a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function select(string $fields): self
    {
        $this->requireTable();
        $this->select = $fields === '*' ? '*' : implode(', ', array_map(
            static fn (string $f): string => Identifier::quote(trim($f)),
            explode(',', $fields)
        ));
        return $this;
    }

    /**
     * Add a comparison, combined with the previous conditions by AND.
     *
     * Two call forms, told apart by argument count rather than by whether
     * $value is null: where($column, $value) compares for equality, and
     * where($column, $operator, $value) uses an operator from
     * {@see ComparisonOperator}. A null value compiles to IS NULL in the
     * two-argument form and with "=", and to IS NOT NULL with "!="; any other
     * operator with null is rejected, because SQL never evaluates such a
     * comparison to true.
     *
     * @param mixed $operator The comparison operator (three-argument form) or
     *                        the value to compare with (two-argument form).
     * @param mixed $value The value to compare with (three-argument form).
     * @throws \InvalidArgumentException When $column is not a valid identifier,
     *                                   $operator is not in {@see ComparisonOperator},
     *                                   or $value is null with an operator other
     *                                   than "=" or "!=".
     * @throws \LogicException When no table is set.
     */
    public function where(string $column, mixed $operator, mixed $value = null): self
    {
        return $this->addComparison('AND', $column, $operator, $value, func_num_args() === 2);
    }

    /**
     * Add a comparison, combined with the previous conditions by OR.
     *
     * Takes the same call forms and null rules as {@see where()}. AND binds
     * tighter than OR, so where('a', 1)->where('b', 2)->orWhere('c', 3)
     * matches (a AND b) OR c; use {@see whereGroup()} to group differently.
     *
     * @param mixed $operator The comparison operator (three-argument form) or
     *                        the value to compare with (two-argument form).
     * @param mixed $value The value to compare with (three-argument form).
     * @throws \InvalidArgumentException When $column is not a valid identifier,
     *                                   $operator is not in {@see ComparisonOperator},
     *                                   or $value is null with an operator other
     *                                   than "=" or "!=".
     * @throws \LogicException When no table is set.
     * @since 1.0.0
     */
    public function orWhere(string $column, mixed $operator, mixed $value = null): self
    {
        return $this->addComparison('OR', $column, $operator, $value, func_num_args() === 2);
    }

    /**
     * Match rows where $column is NULL, combined with the previous conditions by AND.
     *
     * @throws \InvalidArgumentException When $column is not a valid identifier.
     * @throws \LogicException When no table is set.
     * @since 1.0.0
     */
    public function whereNull(string $column): self
    {
        $this->requireTable();
        return $this->addClause('AND', Identifier::quote($column) . ' IS NULL', []);
    }

    /**
     * Match rows where $column is not NULL, combined with the previous conditions by AND.
     *
     * @throws \InvalidArgumentException When $column is not a valid identifier.
     * @throws \LogicException When no table is set.
     * @since 1.0.0
     */
    public function whereNotNull(string $column): self
    {
        $this->requireTable();
        return $this->addClause('AND', Identifier::quote($column) . ' IS NOT NULL', []);
    }

    /**
     * Match rows where $column equals one of $values, combined with the
     * previous conditions by AND.
     *
     * Each value is a bound parameter. An empty list matches no row. Null is
     * rejected because IN never matches it; use {@see whereNull()}. The list
     * is not split into batches, so together with the other bound values it
     * must fit the driver's placeholder limit for one statement (65535 on
     * MySQL).
     *
     * @param array<mixed> $values
     * @throws \InvalidArgumentException When $column is not a valid identifier
     *                                   or $values contains null.
     * @throws \LogicException When no table is set.
     * @since 1.0.0
     */
    public function whereIn(string $column, array $values): self
    {
        return $this->addIn($column, $values, false);
    }

    /**
     * Match rows where $column equals none of $values, combined with the
     * previous conditions by AND.
     *
     * Each value is a bound parameter. An empty list excludes nothing, so
     * every row passes this condition. Null is rejected because a null in
     * NOT IN makes the condition fail for every row; use
     * {@see whereNotNull()}. Like a comparison, NOT IN does not match rows
     * whose $column is NULL. The list is not split into batches, so together
     * with the other bound values it must fit the driver's placeholder limit
     * for one statement (65535 on MySQL).
     *
     * @param array<mixed> $values
     * @throws \InvalidArgumentException When $column is not a valid identifier
     *                                   or $values contains null.
     * @throws \LogicException When no table is set.
     * @since 1.0.0
     */
    public function whereNotIn(string $column, array $values): self
    {
        return $this->addIn($column, $values, true);
    }

    /**
     * Add the conditions $callback builds as one parenthesized group,
     * combined with the previous conditions by AND.
     *
     * $callback receives a new Query on the same table and adds conditions
     * to it; its return value is ignored. A group without conditions adds
     * nothing.
     *
     * @param callable(Query): mixed $callback
     * @throws \LogicException When no table is set, or $callback sets anything
     *                         other than conditions on the group.
     * @since 1.0.0
     */
    public function whereGroup(callable $callback): self
    {
        return $this->addGroup('AND', $callback);
    }

    /**
     * Add the conditions $callback builds as one parenthesized group,
     * combined with the previous conditions by OR.
     *
     * Works like {@see whereGroup()}.
     *
     * @param callable(Query): mixed $callback
     * @throws \LogicException When no table is set, or $callback sets anything
     *                         other than conditions on the group.
     * @since 1.0.0
     */
    public function orWhereGroup(callable $callback): self
    {
        return $this->addGroup('OR', $callback);
    }

    /**
     * Join another table on an equality-shaped condition between two
     * columns, e.g. join('profiles', 'users.id', '=', 'profiles.user_id').
     *
     * @throws \InvalidArgumentException When $table/$first/$second is not a valid
     *                                   identifier or $operator is not in {@see ComparisonOperator}.
     * @throws \LogicException When no table is set.
     */
    public function join(string $table, string $first, string $operator, string $second, JoinType $type = JoinType::Inner): self
    {
        $this->requireTable();
        $op = self::operator($operator);

        $this->joins[] = "{$type->value} JOIN " . Identifier::quote($table)
            . ' ON ' . Identifier::quote($first) . ' ' . $op->value . ' ' . Identifier::quote($second);
        return $this;
    }

    /**
     * @throws \InvalidArgumentException When $table/$first/$second is not a valid
     *                                   identifier or $operator is not in {@see ComparisonOperator}.
     * @throws \LogicException When no table is set.
     */
    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, JoinType::Left);
    }

    /**
     * @throws \InvalidArgumentException When $table/$first/$second is not a valid
     *                                   identifier or $operator is not in {@see ComparisonOperator}.
     * @throws \LogicException When no table is set.
     */
    public function rightJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, JoinType::Right);
    }

    /**
     * @throws \InvalidArgumentException When $column is not a valid identifier
     *                                   or $direction is not "ASC"/"DESC".
     * @throws \LogicException When no table is set.
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->requireTable();
        $direction = strtoupper($direction);
        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new \InvalidArgumentException("Unsupported sort direction: \"{$direction}\"");
        }

        $this->orderBy[] = Identifier::quote($column) . ' ' . $direction;
        return $this;
    }

    /** @throws \LogicException When no table is set. */
    public function limit(int $limit): self
    {
        $this->requireTable();
        $this->limit = $limit;
        return $this;
    }

    /** @throws \LogicException When no table is set. */
    public function offset(int $offset): self
    {
        $this->requireTable();
        $this->offset = $offset;
        return $this;
    }

    /**
     * @return array<int, array<string, mixed>>
     * @throws \LogicException When no table is set.
     */
    public function get(): array
    {
        [$sql, $bindings] = $this->toSelectSql();
        return $this->db->query($sql, $bindings)->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     * @throws \LogicException When no table is set.
     */
    public function first(): ?array
    {
        $clone = clone $this;
        $clone->limit(1);
        $result = $clone->get();
        return $result[0] ?? null;
    }

    /**
     * A page of results plus the total row count across every page. The
     * count query reuses this query's conditions and joins but ignores its
     * limit, offset and order, because a page is not counted against itself.
     *
     * @throws \InvalidArgumentException When $perPage or $page is less than 1.
     * @throws \LogicException When no table is set.
     */
    public function paginate(int $perPage = 15, int $page = 1): Paginator
    {
        $this->requireTable();
        if ($perPage < 1) {
            throw new \InvalidArgumentException('perPage must be at least 1.');
        }
        if ($page < 1) {
            throw new \InvalidArgumentException('page must be at least 1.');
        }

        $total = $this->count();

        $items = (clone $this)
            ->limit($perPage)
            ->offset(($page - 1) * $perPage)
            ->get();

        return new Paginator($items, $total, $perPage, $page);
    }

    /**
     * @throws \InvalidArgumentException When $column is not "*" or a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function count(string $column = '*'): int
    {
        return (int)($this->aggregate('COUNT', $column) ?? 0);
    }

    /**
     * @throws \InvalidArgumentException When $column is not a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function sum(string $column): int|float
    {
        $result = $this->aggregate('SUM', $column);
        return is_numeric($result) ? $result + 0 : 0;
    }

    /**
     * @throws \InvalidArgumentException When $column is not a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function avg(string $column): int|float|null
    {
        $result = $this->aggregate('AVG', $column);
        return is_numeric($result) ? $result + 0 : null;
    }

    /**
     * @throws \InvalidArgumentException When $column is not a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function min(string $column): mixed
    {
        return $this->aggregate('MIN', $column);
    }

    /**
     * @throws \InvalidArgumentException When $column is not a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function max(string $column): mixed
    {
        return $this->aggregate('MAX', $column);
    }

    /**
     * @param array<string, mixed> $data
     * @throws \InvalidArgumentException When a key of $data is not a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function insert(array $data): string
    {
        $table = $this->requireTable();
        $keys = array_map(Identifier::quote(...), array_keys($data));
        $fields = implode(', ', $keys);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));

        $sql = "INSERT INTO {$table} ($fields) VALUES ($placeholders)";

        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     * @throws \InvalidArgumentException When a key of $data is not a valid identifier.
     * @throws \LogicException When no table is set.
     */
    public function update(array $data): int
    {
        $table = $this->requireTable();
        $set = [];
        $bindings = [];
        foreach ($data as $key => $value) {
            $set[] = Identifier::quote($key) . ' = ?';
            $bindings[] = $value;
        }
        [$where, $whereBindings] = $this->compileWhere();

        // SET placeholders precede WHERE placeholders in the statement.
        return $this->db->query(
            "UPDATE {$table} SET " . implode(', ', $set) . $where,
            [...$bindings, ...$whereBindings]
        )->rowCount();
    }

    /** @throws \LogicException When no table is set. */
    public function delete(): int
    {
        $table = $this->requireTable();
        [$where, $bindings] = $this->compileWhere();

        return $this->db->query("DELETE FROM {$table}{$where}", $bindings)->rowCount();
    }

    /**
     * @throws \InvalidArgumentException When $column is not "*" or a valid identifier.
     * @throws \LogicException When no table is set.
     */
    private function aggregate(string $function, string $column): mixed
    {
        $table = $this->requireTable();
        $col = $column === '*' ? '*' : Identifier::quote($column);
        [$where, $bindings] = $this->compileWhere();
        $sql = "SELECT {$function}({$col}) AS aggregate FROM {$table}" . $this->compileJoins() . $where;

        $row = $this->db->query($sql, $bindings)->fetch();
        return $row === false ? null : $row['aggregate'];
    }

    /**
     * @return array{0: string, 1: list<mixed>}
     * @throws \LogicException When no table is set.
     */
    private function toSelectSql(): array
    {
        $table = $this->requireTable();
        [$where, $bindings] = $this->compileWhere();
        $sql = "SELECT {$this->select} FROM {$table}" . $this->compileJoins() . $where;
        if ($this->orderBy !== []) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }
        return [$sql, $bindings];
    }

    private function compileJoins(): string
    {
        $sql = '';
        foreach ($this->joins as $join) {
            $sql .= " {$join}";
        }
        return $sql;
    }

    /**
     * The WHERE clause with a leading space, or an empty string without
     * conditions, and its bindings in placeholder order.
     *
     * @return array{0: string, 1: list<mixed>}
     */
    private function compileWhere(): array
    {
        if ($this->clauses === []) {
            return ['', []];
        }
        [$conditions, $bindings] = $this->compileConditions();
        return [' WHERE ' . $conditions, $bindings];
    }

    /**
     * The conditions joined by their booleans (the first one's is not used)
     * and their bindings in clause order.
     *
     * @return array{0: string, 1: list<mixed>}
     */
    private function compileConditions(): array
    {
        $sql = '';
        $bindings = [];
        foreach ($this->clauses as $i => $clause) {
            $sql .= $i === 0 ? $clause['sql'] : " {$clause['boolean']} {$clause['sql']}";
            foreach ($clause['bindings'] as $binding) {
                $bindings[] = $binding;
            }
        }
        return [$sql, $bindings];
    }

    /**
     * @param 'AND'|'OR' $boolean
     * @throws \InvalidArgumentException When $column or $operator is not valid, or $value is null with an operator other than "=" or "!=".
     * @throws \LogicException When no table is set.
     */
    private function addComparison(string $boolean, string $column, mixed $operator, mixed $value, bool $shorthand): self
    {
        $this->requireTable();
        if ($shorthand) {
            $value = $operator;
            $op = ComparisonOperator::Equal;
        } else {
            $op = self::operator($operator);
        }
        $quoted = Identifier::quote($column);

        if ($value !== null) {
            return $this->addClause($boolean, "{$quoted} {$op->value} ?", [$value]);
        }

        return match ($op) {
            ComparisonOperator::Equal => $this->addClause($boolean, "{$quoted} IS NULL", []),
            ComparisonOperator::NotEqual => $this->addClause($boolean, "{$quoted} IS NOT NULL", []),
            default => throw new \InvalidArgumentException(
                "Operator \"{$op->value}\" cannot compare with null; use \"=\" or \"!=\", whereNull() or whereNotNull()."
            ),
        };
    }

    /**
     * @param array<mixed> $values
     * @throws \InvalidArgumentException When $column is not a valid identifier or $values contains null.
     * @throws \LogicException When no table is set.
     */
    private function addIn(string $column, array $values, bool $not): self
    {
        $this->requireTable();
        $quoted = Identifier::quote($column);
        $values = array_values($values);
        if (in_array(null, $values, true)) {
            throw new \InvalidArgumentException('IN values cannot contain null; use whereNull() or whereNotNull().');
        }

        if ($values === []) {
            // "IN ()" is a syntax error on MySQL and SQLite.
            return $this->addClause('AND', $not ? '1 = 1' : '1 = 0', []);
        }

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        return $this->addClause('AND', $quoted . ($not ? ' NOT IN (' : ' IN (') . $placeholders . ')', $values);
    }

    /**
     * @param 'AND'|'OR' $boolean
     * @param callable(Query): mixed $callback
     * @throws \LogicException When no table is set, or $callback sets anything other than conditions on the group.
     */
    private function addGroup(string $boolean, callable $callback): self
    {
        $group = new self($this->db);
        $group->table = $this->requireTable();
        $callback($group);

        if ($group->select !== '*' || $group->joins !== [] || $group->orderBy !== []
            || $group->limit !== null || $group->offset !== null) {
            throw new \LogicException(
                'A condition group takes only conditions; set columns, joins, order and limits on the outer query.'
            );
        }
        if ($group->clauses === []) {
            return $this;
        }

        [$sql, $bindings] = $group->compileConditions();
        return $this->addClause($boolean, "({$sql})", $bindings);
    }

    /**
     * @param 'AND'|'OR' $boolean
     * @param list<mixed> $bindings
     */
    private function addClause(string $boolean, string $sql, array $bindings): self
    {
        $this->clauses[] = ['boolean' => $boolean, 'sql' => $sql, 'bindings' => $bindings];
        return $this;
    }

    /** @throws \InvalidArgumentException When $operator is not a string in {@see ComparisonOperator}. */
    private static function operator(mixed $operator): ComparisonOperator
    {
        if (!is_string($operator)) {
            throw new \InvalidArgumentException('Comparison operator must be a string.');
        }

        return ComparisonOperator::tryFrom(strtoupper($operator))
            ?? throw new \InvalidArgumentException("Unsupported comparison operator: \"{$operator}\"");
    }

    /**
     * The quoted table name.
     *
     * @throws \LogicException When no table is set.
     */
    private function requireTable(): string
    {
        return $this->table ?? throw new \LogicException(
            'No table set: call table() first and use the query it returns; table() does not change the query it is called on.'
        );
    }
}
