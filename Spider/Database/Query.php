<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Fluent query builder.
 *
 * Values are always bound as parameters. Identifiers (table, column, operator,
 * order direction) are interpolated verbatim and are NOT escaped — callers must
 * never pass unvalidated user input as an identifier.
 */
class Query
{
    protected DatabaseInterface $db;
    protected string $table;
    /** @var string[] */
    protected array $where = [];
    /** @var array<int|string, mixed> */
    protected array $params = [];
    /** @var mixed[] */
    protected array $bindings = [];
    protected string $select = '*';
    protected ?int $limit = null;
    protected ?int $offset = null;
    /** @var string[] */
    protected array $orderBy = [];

    public function __construct(DatabaseInterface $db)
    {
        $this->db = $db;
    }

    public function table(string $table): self
    {
        $this->table = $table;
        return $this;
    }

    public function select(string $fields): self
    {
        $this->select = $fields;
        return $this;
    }

    public function where(string $column, string $operator, mixed $value = null): self
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }

        $this->where[] = "$column $operator ?";
        $this->bindings[] = $value;
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $this->orderBy[] = "$column $direction";
        return $this;
    }

    public function limit(int $limit): self
    {
        $this->limit = $limit;
        return $this;
    }

    /** @return array<int, array<string, mixed>> */
    public function get(): array
    {
        $sql = "SELECT {$this->select} FROM {$this->table}";
        if (!empty($this->where)) {
            $sql .= ' WHERE ' . implode(' AND ', $this->where);
        }
        if (!empty($this->orderBy)) {
            $sql .= ' ORDER BY ' . implode(', ', $this->orderBy);
        }
        if ($this->limit) {
            $sql .= ' LIMIT ' . $this->limit;
        }

        return $this->db->query($sql, $this->bindings)->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function first(): ?array
    {
        $this->limit(1);
        $result = $this->get();
        return $result[0] ?? null;
    }

    /** @param array<string, mixed> $data */
    public function insert(array $data): string
    {
        $keys = array_keys($data);
        $fields = implode(', ', $keys);
        $placeholders = implode(', ', array_fill(0, count($keys), '?'));

        $sql = "INSERT INTO {$this->table} ($fields) VALUES ($placeholders)";

        $this->db->query($sql, array_values($data));
        return $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(array $data): int
    {
        $set = [];
        $values = [];
        foreach ($data as $key => $value) {
            $set[] = "$key = ?";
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
}
