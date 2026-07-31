<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Fluent query builder.
 *
 * Values are always bound as parameters. Identifiers (table, column) are
 * validated against an allow-list and quoted via {@see Identifier::quote()};
 * the where() operator and join() type are validated against
 * {@see ComparisonOperator} / {@see JoinType}. No caller-supplied string
 * reaches SQL without validation (closes audit finding F-06).
 */
class Query
{
    protected DatabaseInterface $db;
    protected string $table;
    /** @var string[] */
    protected array $where = [];
    /** @var mixed[] */
    protected array $bindings = [];
    protected string $select = '*';
    /** @var string[] */
    protected array $joins = [];
    protected ?int $limit = null;
    protected ?int $offset = null;
    /** @var string[] */
    protected array $orderBy = [];

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    /** @throws \InvalidArgumentException When $table is not a valid identifier. */
    public function table(string $table): self
    {
        $this->table = Identifier::quote($table);
        return $this;
    }

    /**
     * Column list to select. Accepts "*" or a comma-separated list of
     * identifiers; expressions (aliases, aggregates) are not supported yet.
     *
     * @throws \InvalidArgumentException When a column is not a valid identifier.
     */
    public function select(string $fields): self
    {
        $this->select = $fields === '*' ? '*' : implode(', ', array_map(
            static fn (string $f): string => Identifier::quote(trim($f)),
            explode(',', $fields)
        ));
        return $this;
    }

    /**
     * Two call forms: where($column, $value) shorthand for equality, or
     * where($column, $operator, $value) with an explicit operator. The forms
     * are told apart by argument count, not by whether $value is null, so
     * where($column, 'IS', null) is unambiguous.
     *
     * @param mixed $operator The comparison operator (3-arg form) or the
     *                        equality value (2-arg shorthand form).
     * @throws \InvalidArgumentException When $column is not a valid identifier,
     *                                    the 2-arg form's operator position is
     *                                    used, or $operator is not in {@see ComparisonOperator}.
     */
    public function where(string $column, mixed $operator, mixed $value = null): self
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = ComparisonOperator::Equal->value;
        } elseif (!is_string($operator)) {
            throw new \InvalidArgumentException('Comparison operator must be a string.');
        }

        $op = ComparisonOperator::tryFrom(strtoupper($operator));
        if ($op === null) {
            throw new \InvalidArgumentException("Unsupported comparison operator: \"{$operator}\"");
        }

        $this->where[] = Identifier::quote($column) . ' ' . $op->value . ' ?';
        $this->bindings[] = $value;
        return $this;
    }

    /**
     * Join another table on an equality-shaped condition between two
     * columns, e.g. join('profiles', 'users.id', '=', 'profiles.user_id').
     *
     * @throws \InvalidArgumentException When $table/$first/$second is not a valid
     *                                    identifier or $operator is not in {@see ComparisonOperator}.
     */
    public function join(string $table, string $first, string $operator, string $second, JoinType $type = JoinType::Inner): self
    {
        $op = ComparisonOperator::tryFrom(strtoupper($operator));
        if ($op === null) {
            throw new \InvalidArgumentException("Unsupported comparison operator: \"{$operator}\"");
        }

        $this->joins[] = "{$type->value} JOIN " . Identifier::quote($table)
            . ' ON ' . Identifier::quote($first) . ' ' . $op->value . ' ' . Identifier::quote($second);
        return $this;
    }

    /** @throws \InvalidArgumentException When $table/$first/$second is not a valid identifier or $operator is not in {@see ComparisonOperator}. */
    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, JoinType::Left);
    }

    /** @throws \InvalidArgumentException When $table/$first/$second is not a valid identifier or $operator is not in {@see ComparisonOperator}. */
    public function rightJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, JoinType::Right);
    }

    /**
     * @throws \InvalidArgumentException When $column is not a valid identifier
     *                                    or $direction is not "ASC"/"DESC".
     */
    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction);
        if ($direction !== 'ASC' && $direction !== 'DESC') {
            throw new \InvalidArgumentException("Unsupported sort direction: \"{$direction}\"");
        }

        $this->orderBy[] = Identifier::quote($column) . ' ' . $direction;
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = $offset;
        return $this;
    }

    /** @return array<int, array<string, mixed>> */
    public function get(): array
    {
        return $this->db->query($this->toSelectSql(), $this->bindings)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function first(): ?array
    {
        $clone = clone $this;
        $clone->limit(1);
        $result = $clone->get();
        return $result[0] ?? null;
    }

    /**
     * A page of results plus the total row count across every page (the
     * count query reuses this instance's where()/join() but ignores its
     * limit/offset/order — a page is not counted against itself).
     *
     * @throws \InvalidArgumentException When $perPage or $page is less than 1.
     */
    public function paginate(int $perPage = 15, int $page = 1): Paginator
    {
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

    /** @throws \InvalidArgumentException When $column is not "*" or a valid identifier. */
    public function count(string $column = '*'): int
    {
        return (int)($this->aggregate('COUNT', $column) ?? 0);
    }

    /** @throws \InvalidArgumentException When $column is not a valid identifier. */
    public function sum(string $column): int|float
    {
        $result = $this->aggregate('SUM', $column);
        return is_numeric($result) ? $result + 0 : 0;
    }

    /** @throws \InvalidArgumentException When $column is not a valid identifier. */
    public function avg(string $column): int|float|null
    {
        $result = $this->aggregate('AVG', $column);
        return is_numeric($result) ? $result + 0 : null;
    }

    /** @throws \InvalidArgumentException When $column is not a valid identifier. */
    public function min(string $column): mixed
    {
        return $this->aggregate('MIN', $column);
    }

    /** @throws \InvalidArgumentException When $column is not a valid identifier. */
    public function max(string $column): mixed
    {
        return $this->aggregate('MAX', $column);
    }

    /**
     * @param array<string, mixed> $data
     * @throws \InvalidArgumentException When a key of $data is not a valid identifier.
     */
    public function insert(array $data): string
    {
        $keys = array_map(Identifier::quote(...), array_keys($data));
        $fields = implode(', ', $keys);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));

        $sql = "INSERT INTO {$this->table} ($fields) VALUES ($placeholders)";

        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     * @throws \InvalidArgumentException When a key of $data is not a valid identifier.
     */
    public function update(array $data): int
    {
        $set = [];
        $values = [];
        foreach ($data as $key => $value) {
            $set[] = Identifier::quote($key) . ' = ?';
            $values[] = $value;
        }
        // SET bindings must precede WHERE bindings to match placeholder order.
        $allParams = array_merge($values, $this->bindings);

        $sql = "UPDATE {$this->table} SET " . implode(', ', $set);
        if (!empty($this->where)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }

        return $this->db->query($sql, $allParams)->rowCount();
    }

    public function delete(): int
    {
        $sql = "DELETE FROM {$this->table}";
        if (!empty($this->where)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }
        return $this->db->query($sql, $this->bindings)->rowCount();
    }

    /**
     * @throws \InvalidArgumentException When $column is not "*" or a valid identifier.
     */
    private function aggregate(string $function, string $column): mixed
    {
        $col = $column === '*' ? '*' : Identifier::quote($column);
        $sql = "SELECT {$function}({$col}) AS aggregate FROM {$this->table}";
        foreach ($this->joins as $join) {
            $sql .= " {$join}";
        }
        if (!empty($this->where)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }

        $row = $this->db->query($sql, $this->bindings)->fetch();
        return $row === false ? null : $row['aggregate'];
    }

    private function toSelectSql(): string
    {
        $sql = "SELECT {$this->select} FROM {$this->table}";
        foreach ($this->joins as $join) {
            $sql .= " {$join}";
        }
        if (!empty($this->where)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }
        if (!empty($this->orderBy)) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }
        if ($this->limit !== null) {
            $sql .= ' LIMIT ' . $this->limit;
        }
        if ($this->offset !== null) {
            $sql .= ' OFFSET ' . $this->offset;
        }
        return $sql;
    }
}
